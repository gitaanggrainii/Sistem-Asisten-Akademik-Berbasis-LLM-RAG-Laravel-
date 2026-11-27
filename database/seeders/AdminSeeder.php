<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@asisten.test',
                'password' => 'admin123',
                'role' => UserRole::Admin,
                'is_active' => true,
                'onboarded_at' => now(),
            ],
        );
    }
}
