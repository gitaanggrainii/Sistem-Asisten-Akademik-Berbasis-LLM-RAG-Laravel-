<?php

namespace App\Services\AI\DTOs;

use App\Enums\TrainingStatus;
use Carbon\CarbonImmutable;

/**
 * Status job training dari layanan AI.
 * FastAPI memakai status bahasa Inggris (queued, running, succeeded, failed, cancelled)
 * yang dipetakan ke enum TrainingStatus.
 */
final readonly class TrainingJobResult
{
    public function __construct(
        public string $externalJobId,
        public TrainingStatus $status,
        public int $progress = 0,
        public ?string $message = null,
        public ?string $modelVersion = null,
        public ?string $llmModel = null,
        public ?CarbonImmutable $startedAt = null,
        public ?CarbonImmutable $finishedAt = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            externalJobId: (string) ($data['job_id'] ?? ''),
            status: self::mapStatus((string) ($data['status'] ?? 'queued')),
            progress: max(0, min(100, (int) ($data['progress'] ?? 0))),
            message: $data['message'] ?? null,
            modelVersion: $data['model_version'] ?? null,
            llmModel: $data['llm_model'] ?? null,
            startedAt: ! empty($data['started_at']) ? CarbonImmutable::parse($data['started_at']) : null,
            finishedAt: ! empty($data['finished_at']) ? CarbonImmutable::parse($data['finished_at']) : null,
        );
    }

    public static function mapStatus(string $status): TrainingStatus
    {
        return match ($status) {
            'queued', 'pending' => TrainingStatus::Antre,
            'running', 'in_progress' => TrainingStatus::Berjalan,
            'succeeded', 'success', 'completed' => TrainingStatus::Berhasil,
            'cancelled', 'canceled' => TrainingStatus::Dibatalkan,
            'failed', 'error' => TrainingStatus::Gagal,
            default => TrainingStatus::tryFrom($status) ?? TrainingStatus::Antre,
        };
    }
}
