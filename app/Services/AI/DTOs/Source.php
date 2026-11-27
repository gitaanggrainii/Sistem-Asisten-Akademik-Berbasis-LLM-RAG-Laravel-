<?php

namespace App\Services\AI\DTOs;

/** Sumber jawaban: potongan dokumen + halaman. */
final readonly class Source
{
    public function __construct(
        public int $documentId,
        public string $title,
        public ?int $page = null,
        public ?string $snippet = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            documentId: (int) ($data['document_id'] ?? 0),
            title: (string) ($data['title'] ?? 'Dokumen'),
            page: isset($data['page']) ? (int) $data['page'] : null,
            snippet: $data['snippet'] ?? null,
        );
    }

    /** Format yang disimpan di kolom chat_messages.sources. */
    public function toArray(): array
    {
        return [
            'document_id' => $this->documentId,
            'title' => $this->title,
            'page' => $this->page,
        ];
    }
}
