<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class MahasiswaSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'gita'],
            [
                'name' => 'Gita Anggraini',
                'email' => 'gita@asisten.test',
                'nim' => '2200000001',
                'prodi' => 'Informatika',
                'semester' => 5,
                'password' => 'gita123',
                'role' => UserRole::Mahasiswa,
                'is_active' => true,
                'onboarded_at' => now(),
            ],
        );
    }
}
