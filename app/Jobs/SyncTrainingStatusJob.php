<?php

namespace App\Jobs;

use App\Models\TrainingJob;
use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Mengambil status terbaru sebuah TrainingJob dari layanan AI.
 * Selama job masih berjalan, job ini menjadwalkan dirinya lagi (maks. $maxChecks kali).
 */
class SyncTrainingStatusJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public TrainingJob $trainingJob,
        public bool $reschedule = true,
        public int $attempt = 1,
        public int $maxChecks = 240,
        public int $intervalSeconds = 15,
    ) {}

    public function handle(AiServiceInterface $ai): void
    {
        $job = $this->trainingJob->fresh();

        if (! $job || ! $job->external_job_id || $job->status->isFinished()) {
            return;
        }

        try {
            $job->applyResult($ai->trainingStatus($job->external_job_id));
        } catch (AiServiceException $e) {
            Log::warning('Gagal sinkron status training', ['training_job_id' => $job->id, 'error' => $e->getMessage()]);
        }

        if ($this->reschedule && $job->status->isActive() && $this->attempt < $this->maxChecks) {
            self::dispatch($job, true, $this->attempt + 1, $this->maxChecks, $this->intervalSeconds)
                ->delay(now()->addSeconds($this->intervalSeconds));
        }
    }
}
