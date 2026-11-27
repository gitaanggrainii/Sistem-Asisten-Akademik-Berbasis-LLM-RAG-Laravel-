<?php

namespace Database\Seeders;

use App\Enums\TrainingStatus;
use App\Enums\TrainingType;
use App\Models\AiModelVersion;
use App\Models\TrainingJob;
use App\Models\User;
use Illuminate\Database\Seeder;

class AiSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        AiModelVersion::create([
            'version' => 'v1.0.0',
            'embedding_model' => 'intfloat/multilingual-e5-base',
            'llm_model' => 'llama-3.1-8b-instruct',
            'notes' => 'Versi awal knowledge base.',
            'is_active' => false,
            'activated_at' => now()->subDays(30),
            'created_at' => now()->subDays(30),
        ]);

        $v2 = AiModelVersion::create([
            'version' => 'v1.1.0',
            'embedding_model' => 'intfloat/multilingual-e5-base',
            'llm_model' => 'llama-3.1-8b-instruct',
            'notes' => 'Reindex dengan chunk size 1000 / overlap 200.',
            'is_active' => true,
            'activated_at' => now()->subDays(6),
            'created_at' => now()->subDays(6),
        ]);

        $defaults = [
            'scope' => 'all',
            'course_ids' => [],
            'embedding_model' => 'intfloat/multilingual-e5-base',
            'chunk_size' => 1000,
            'chunk_overlap' => 200,
        ];

        TrainingJob::create([
            'triggered_by' => $admin->id,
            'type' => TrainingType::Reindex,
            'parameters' => $defaults + ['notes' => 'Reindex mingguan.'],
            'status' => TrainingStatus::Berhasil,
            'external_job_id' => 'job_seed_reindex_001',
            'ai_model_version_id' => $v2->id,
            'progress' => 100,
            'message' => 'Reindex selesai: 128 dokumen, 4.312 chunk diindeks.',
            'started_at' => now()->subDays(6)->setTime(20, 0),
            'finished_at' => now()->subDays(6)->setTime(20, 7, 32),
            'created_at' => now()->subDays(6)->setTime(20, 0),
        ]);

        TrainingJob::create([
            'triggered_by' => $admin->id,
            'type' => TrainingType::Finetune,
            'parameters' => $defaults + ['notes' => 'Percobaan fine-tune LoRA.'],
            'status' => TrainingStatus::Gagal,
            'external_job_id' => 'job_seed_finetune_002',
            'progress' => 37,
            'message' => 'CUDA out of memory saat epoch 2. Kurangi batch size atau gunakan GPU yang lebih besar.',
            'started_at' => now()->subDays(3)->setTime(9, 15),
            'finished_at' => now()->subDays(3)->setTime(9, 48, 5),
            'created_at' => now()->subDays(3)->setTime(9, 15),
        ]);

        TrainingJob::create([
            'triggered_by' => $admin->id,
            'type' => TrainingType::Reindex,
            'parameters' => array_merge($defaults, ['notes' => 'Reindex setelah upload materi baru.']),
            'status' => TrainingStatus::Berjalan,
            'external_job_id' => 'job_seed_reindex_003',
            'progress' => 45,
            'message' => 'Membuat embedding chunk 1.940 dari 4.300…',
            'started_at' => now()->subMinutes(4),
            'created_at' => now()->subMinutes(4),
        ]);
    }
}
