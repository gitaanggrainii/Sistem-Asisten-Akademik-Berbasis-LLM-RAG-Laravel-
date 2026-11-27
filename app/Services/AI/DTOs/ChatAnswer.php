<?php

namespace App\Services\AI\DTOs;

/** Jawaban RAG beserta sumber dokumennya. */
final readonly class ChatAnswer
{
    /**
     * @param  list<Source>  $sources
     */
    public function __construct(
        public string $answer,
        public array $sources = [],
        public ?string $modelVersion = null,
        public ?int $latencyMs = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            answer: (string) ($data['answer'] ?? ''),
            sources: array_map(Source::fromArray(...), $data['sources'] ?? []),
            modelVersion: $data['model_version'] ?? null,
            latencyMs: isset($data['latency_ms']) ? (int) $data['latency_ms'] : null,
        );
    }

    /** @return list<array{document_id:int,title:string,page:?int}> */
    public function sourcesToArray(): array
    {
        return array_map(fn (Source $s) => $s->toArray(), $this->sources);
    }
}
