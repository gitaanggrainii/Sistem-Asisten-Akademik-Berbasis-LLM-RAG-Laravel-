<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => null,
            'source_document_id' => null,
            'title' => 'Tugas '.fake()->words(3, true),
            'description' => fake()->paragraph(),
            'deliverables' => ['Laporan PDF', 'Kode sumber'],
            'criteria' => ['Kelengkapan', 'Ketepatan analisis', 'Kerapian'],
            'deadline' => now()->addDays(fake()->numberBetween(1, 20))->setTime(23, 59),
            'weight' => fake()->randomElement([10, 15, 20, 25, 30]),
            'estimated_hours' => fake()->randomElement([3, 4.5, 6, 8, 10]),
            'status' => TaskStatus::BelumMulai,
        ];
    }
}
