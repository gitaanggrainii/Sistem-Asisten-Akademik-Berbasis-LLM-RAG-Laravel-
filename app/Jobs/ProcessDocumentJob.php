<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Kirim dokumen ke layanan AI untuk di-parse, di-chunk, dan di-embed,
 * lalu perbarui status dokumen (menunggu → diproses → siap/gagal).
 */
class ProcessDocumentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> detik */
    public array $backoff = [30, 120];

    public int $timeout = 300;

    public function __construct(public Document $document) {}

    public function handle(AiServiceInterface $ai): void
    {
        $this->document->update([
            'status' => DocumentStatus::Diproses,
            'error_message' => null,
        ]);

        try {
            $result = $ai->ingestDocument($this->document);
        } catch (AiServiceException $e) {
            // Biarkan queue mencoba lagi; status final ditulis di failed().
            $this->document->update(['error_message' => $e->getMessage()]);

            throw $e;
        }

        $this->document->update([
            'status' => $result->status,
            'pages' => $result->pages ?? $this->document->pages,
            'error_message' => $result->status === DocumentStatus::Gagal ? $result->message : null,
            'processed_at' => $result->status === DocumentStatus::Siap ? now() : null,
        ]);
    }

    public function failed(?Throwable $e): void
    {
        $this->document->update([
            'status' => DocumentStatus::Gagal,
            'error_message' => $e?->getMessage() ?? 'Gagal memproses dokumen.',
        ]);
    }
}
