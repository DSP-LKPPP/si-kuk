<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_level_id')->constrained()->restrictOnDelete();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->string('status', 30)->default('draft');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['assessment_level_id', 'status'], 'ase_level_status_idx');
            $table->index(['starts_at', 'ends_at'], 'ase_start_end_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_sessions');
    }
};
