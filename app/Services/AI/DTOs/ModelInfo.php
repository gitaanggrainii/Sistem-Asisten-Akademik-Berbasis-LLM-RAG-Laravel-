<?php

namespace App\Services\AI\DTOs;

use Carbon\CarbonImmutable;

/** Satu versi model/knowledge base di layanan AI. */
final readonly class ModelInfo
{
    public function __construct(
        public string $version,
        public string $embeddingModel,
        public string $llmModel,
        public bool $isActive = false,
        public ?string $notes = null,
        public ?CarbonImmutable $createdAt = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            version: (string) ($data['version'] ?? ''),
            embeddingModel: (string) ($data['embedding_model'] ?? '-'),
            llmModel: (string) ($data['llm_model'] ?? '-'),
            isActive: (bool) ($data['is_active'] ?? false),
            notes: $data['notes'] ?? null,
            createdAt: ! empty($data['created_at']) ? CarbonImmutable::parse($data['created_at']) : null,
        );
    }
}
