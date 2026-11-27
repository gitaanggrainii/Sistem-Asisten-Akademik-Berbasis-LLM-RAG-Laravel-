<?php

namespace App\Services\AI\DTOs;

/** Penjelasan bahasa alami untuk urutan prioritas tugas. */
final readonly class PriorityExplanation
{
    /**
     * @param  array<int, string>  $reasons  task_id => alasan
     */
    public function __construct(
        public array $reasons = [],
        public ?string $summary = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $reasons = [];

        foreach ($data['items'] ?? [] as $item) {
            if (isset($item['task_id'], $item['reason'])) {
                $reasons[(int) $item['task_id']] = (string) $item['reason'];
            }
        }

        return new self(reasons: $reasons, summary: $data['summary'] ?? null);
    }

    public function reasonFor(int $taskId): ?string
    {
        return $this->reasons[$taskId] ?? null;
    }
}
