<?php

namespace App\Services\AI\DTOs;

/** Materi yang relevan dengan sebuah tugas. */
final readonly class RelatedMaterial
{
    public function __construct(
        public int $documentId,
        public string $title,
        public ?int $page = null,
        public ?string $snippet = null,
        public float $score = 0.0,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            documentId: (int) ($data['document_id'] ?? 0),
            title: (string) ($data['title'] ?? 'Dokumen'),
            page: isset($data['page']) ? (int) $data['page'] : null,
            snippet: $data['snippet'] ?? null,
            score: (float) ($data['score'] ?? 0),
        );
    }
}
