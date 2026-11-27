<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('triggered_by')->constrained('users');
            $table->string('type', 20);
            $table->json('parameters');
            $table->string('status', 20)->default('antre')->index();
            $table->string('external_job_id')->nullable()->index();
            $table->foreignId('ai_model_version_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->text('message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_jobs');
    }
};
