<?php

namespace Database\Factories;

use App\Enums\CourseColor;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->randomElement([
                'Basis Data', 'Pemrograman Web', 'Kecerdasan Buatan', 'Jaringan Komputer',
                'Rekayasa Perangkat Lunak', 'Statistika', 'Sistem Operasi', 'Interaksi Manusia dan Komputer',
            ]),
            'code' => fake()->bothify('IF###'),
            'lecturer' => fake()->name(),
            'sks' => fake()->randomElement([2, 3, 4]),
            'color' => fake()->randomElement(CourseColor::cases())->value,
        ];
    }
}
