<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $name = fake()->name();

        return [
            'name' => $name,
            'username' => Str::lower(Str::slug(Str::words($name, 1, ''), '')).fake()->unique()->numberBetween(10, 9999),
            'nim' => (string) fake()->unique()->numerify('22########'),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Mahasiswa,
            'prodi' => fake()->randomElement(['Informatika', 'Sistem Informasi', 'Teknik Komputer', 'Data Science']),
            'semester' => fake()->numberBetween(1, 8),
            'is_active' => true,
            'onboarded_at' => now(),
            'notify_h3' => true,
            'notify_h1' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'nim' => null,
            'prodi' => null,
            'semester' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function notOnboarded(): static
    {
        return $this->state(fn () => ['onboarded_at' => null]);
    }
}
