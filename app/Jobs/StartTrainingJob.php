<?php

namespace App\Jobs;

use App\Enums\TrainingStatus;
use App\Models\TrainingJob;
use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Meminta layanan AI memulai reindex/fine-tune untuk sebuah TrainingJob,
 * menyimpan external_job_id, lalu menjadwalkan sinkronisasi status di background.
 *
 * Halaman admin memanggilnya dengan dispatchSync() supaya error langsung tampil sebagai alert.
 */
class StartTrainingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public TrainingJob $trainingJob) {}

    /** @throws AiServiceException */
    public function handle(AiServiceInterface $ai): void
    {
        try {
            $result = $ai->startTraining($this->trainingJob->type, $this->trainingJob->parameters ?? []);
        } catch (AiServiceException $e) {
            $this->trainingJob->update([
                'status' => TrainingStatus::Gagal,
                'message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }

        $this->trainingJob->applyResult($result);

        if ($this->trainingJob->status->isActive()) {
            // Sinkronisasi berkala oleh queue worker (polling dari UI juga menyinkronkan).
            SyncTrainingStatusJob::dispatch($this->trainingJob)->delay(now()->addSeconds(15));
        }
    }
}
