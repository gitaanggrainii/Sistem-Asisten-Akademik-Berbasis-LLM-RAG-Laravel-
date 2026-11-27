<?php

namespace App\Models;

use App\Enums\TrainingStatus;
use App\Enums\TrainingType;
use App\Services\AI\DTOs\TrainingJobResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingJob extends Model
{
    protected $fillable = [
        'triggered_by',
        'type',
        'parameters',
        'status',
        'external_job_id',
        'ai_model_version_id',
        'progress',
        'message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => TrainingType::class,
            'parameters' => 'array',
            'status' => TrainingStatus::class,
            'progress' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** Durasi terformat, mis. "4 mnt 12 dtk". */
    protected function durationLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->started_at) {
                return null;
            }

            $seconds = (int) $this->started_at->diffInSeconds($this->finished_at ?? now());

            return $seconds >= 60
                ? intdiv($seconds, 60).' mnt '.($seconds % 60).' dtk'
                : $seconds.' dtk';
        });
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', TrainingStatus::activeCases());
    }

    /**
     * Terapkan hasil dari layanan AI (start/status/cancel) ke record ini.
     * Jika job berhasil dan menghasilkan versi model baru, versi tersebut dicatat
     * di `ai_model_versions` (belum aktif — admin mengaktifkannya manual).
     */
    public function applyResult(TrainingJobResult $result): void
    {
        $this->fill([
            'external_job_id' => $result->externalJobId ?: $this->external_job_id,
            'status' => $result->status,
            'progress' => $result->progress,
            'message' => $result->message ?? $this->message,
        ]);

        if ($result->status !== TrainingStatus::Antre && ! $this->started_at) {
            $this->started_at = $result->startedAt ?? now();
        }

        if ($result->status->isFinished() && ! $this->finished_at) {
            $this->finished_at = $result->finishedAt ?? now();
        }

        if ($result->status === TrainingStatus::Berhasil && $result->modelVersion && ! $this->ai_model_version_id) {
            $active = AiModelVersion::active()->first();

            $version = AiModelVersion::firstOrCreate(
                ['version' => $result->modelVersion],
                [
                    'embedding_model' => $this->parameters['embedding_model'] ?? $active?->embedding_model ?? '-',
                    'llm_model' => $result->llmModel ?? $active?->llm_model ?? '-',
                    'notes' => $this->parameters['notes'] ?? 'Dihasilkan oleh training job #'.$this->id,
                ],
            );

            $this->ai_model_version_id = $version->id;
        }

        $this->save();
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function aiModelVersion(): BelongsTo
    {
        return $this->belongsTo(AiModelVersion::class);
    }
}
