<?php

namespace Database\Factories;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title(fake()->words(3, true));

        return [
            'user_id' => User::factory(),
            'course_id' => null,
            'title' => $title,
            'type' => DocumentType::Materi,
            'file_path' => 'documents/'.Str::uuid().'.pdf',
            'original_name' => Str::slug($title).'.pdf',
            'size' => fake()->numberBetween(150_000, 9_000_000),
            'pages' => fake()->numberBetween(5, 80),
            'status' => DocumentStatus::Siap,
            'error_message' => null,
            'processed_at' => now(),
        ];
    }

    public function tugas(): static
    {
        return $this->state(fn () => ['type' => DocumentType::Tugas]);
    }

    public function status(DocumentStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'processed_at' => $status === DocumentStatus::Siap ? now() : null,
            'pages' => $status === DocumentStatus::Siap ? fake()->numberBetween(5, 80) : null,
            'error_message' => $status === DocumentStatus::Gagal ? 'File PDF tidak dapat dibaca (terenkripsi).' : null,
        ]);
    }
}
