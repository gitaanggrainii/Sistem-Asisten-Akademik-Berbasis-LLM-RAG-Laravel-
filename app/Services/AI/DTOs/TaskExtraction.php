<?php

namespace App\Services\AI\DTOs;

use Carbon\CarbonImmutable;

/** Hasil ekstraksi soal tugas dari dokumen. Field null = tidak ditemukan di dokumen. */
final readonly class TaskExtraction
{
    /**
     * @param  list<string>  $deliverables
     * @param  list<string>  $criteria
     * @param  list<array{title:string, estimated_hours:?float}>  $subtasks
     */
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?CarbonImmutable $deadline = null,
        public array $deliverables = [],
        public array $criteria = [],
        public ?int $weight = null,
        public ?float $estimatedHours = null,
        public array $subtasks = [],
        public ?float $confidence = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'] ?? null,
            description: $data['description'] ?? null,
            deadline: ! empty($data['deadline']) ? CarbonImmutable::parse($data['deadline'])->setTimezone(config('app.timezone')) : null,
            deliverables: array_values(array_map('strval', $data['deliverables'] ?? [])),
            criteria: array_values(array_map('strval', $data['criteria'] ?? [])),
            weight: isset($data['weight']) ? (int) $data['weight'] : null,
            estimatedHours: isset($data['estimated_hours']) ? (float) $data['estimated_hours'] : null,
            subtasks: array_map(fn (array $s) => [
                'title' => (string) ($s['title'] ?? ''),
                'estimated_hours' => isset($s['estimated_hours']) ? (float) $s['estimated_hours'] : null,
            ], $data['subtasks'] ?? []),
            confidence: isset($data['confidence']) ? (float) $data['confidence'] : null,
        );
    }

    /** Untuk dikirim ke form (JSON) di halaman tambah tugas. */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'deadline_date' => $this->deadline?->format('Y-m-d'),
            'deadline_time' => $this->deadline?->format('H:i'),
            'deliverables' => $this->deliverables,
            'criteria' => $this->criteria,
            'weight' => $this->weight,
            'estimated_hours' => $this->estimatedHours,
            'subtasks' => $this->subtasks,
            'confidence' => $this->confidence,
        ];
    }
}
