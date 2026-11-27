<?php

namespace App\Services\AI\DTOs;

use Carbon\CarbonImmutable;

/** Hasil pemeriksaan kesehatan layanan AI. */
final readonly class HealthStatus
{
    public function __construct(
        public bool $online,
        public ?string $activeModel = null,
        public ?int $latencyMs = null,
        public ?string $message = null,
        public ?string $serviceVersion = null,
        public array $components = [],
        public ?CarbonImmutable $checkedAt = null,
    ) {}

    public static function fromArray(array $data, ?int $latencyMs = null): self
    {
        return new self(
            online: ($data['status'] ?? null) === 'ok',
            activeModel: $data['active_model'] ?? null,
            latencyMs: $latencyMs,
            message: $data['message'] ?? null,
            serviceVersion: $data['version'] ?? null,
            components: $data['components'] ?? [],
            checkedAt: CarbonImmutable::now(),
        );
    }

    public static function offline(string $message, ?int $latencyMs = null): self
    {
        return new self(online: false, latencyMs: $latencyMs, message: $message, checkedAt: CarbonImmutable::now());
    }

    public function toArray(): array
    {
        return [
            'online' => $this->online,
            'active_model' => $this->activeModel,
            'latency_ms' => $this->latencyMs,
            'message' => $this->message,
            'service_version' => $this->serviceVersion,
            'components' => $this->components,
            'checked_at' => $this->checkedAt?->toIso8601String(),
        ];
    }
}
