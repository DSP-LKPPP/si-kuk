<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Berita Acara Pelaksanaan (BAP), disimpan terpisah agar data jadwal awal tidak tertimpa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_session_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_session_id')->unique('asr_session_unique')->constrained('assessment_sessions')->cascadeOnDelete();
            $table->string('external_id', 100)->nullable();
            $table->text('proctor_names')->nullable();
            $table->text('location')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('attended')->nullable();
            $table->unsignedInteger('passed')->nullable();
            $table->unsignedInteger('disqualified')->nullable();
            $table->integer('highest_score')->nullable();
            $table->integer('lowest_score')->nullable();
            $table->unsignedInteger('pass_percentage')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('source_count')->default(1);
            $table->dateTime('reported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_session_reports');
    }
};
