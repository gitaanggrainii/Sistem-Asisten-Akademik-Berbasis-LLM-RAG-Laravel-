<?php

namespace App\Services\AI\DTOs;

use App\Enums\DocumentStatus;

/** Hasil ingest dokumen (parse → chunk → embed). */
final readonly class IngestResult
{
    public function __construct(
        public int $documentId,
        public DocumentStatus $status,
        public ?int $pages = null,
        public ?int $chunks = null,
        public ?string $message = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            documentId: (int) ($data['document_id'] ?? 0),
            status: match ($data['status'] ?? 'processing') {
                'ready' => DocumentStatus::Siap,
                'failed' => DocumentStatus::Gagal,
                default => DocumentStatus::Diproses,
            },
            pages: isset($data['pages']) ? (int) $data['pages'] : null,
            chunks: isset($data['chunks']) ? (int) $data['chunks'] : null,
            message: $data['message'] ?? null,
        );
    }
}
