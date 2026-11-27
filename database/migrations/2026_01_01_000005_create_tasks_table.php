<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('source_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('deliverables')->nullable();
            $table->json('criteria')->nullable();
            $table->dateTime('deadline')->index();
            $table->unsignedTinyInteger('weight')->nullable()->comment('persen');
            $table->decimal('estimated_hours', 5, 1)->nullable();
            $table->string('status', 20)->default('belum_mulai')->index();
            $table->decimal('priority_score', 5, 2)->nullable();
            $table->text('priority_reason')->nullable();
            $table->timestamp('priority_updated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
