<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_import_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_import_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('status', 30)->default('pending');
            $table->json('source_data');
            $table->json('normalized_data')->nullable();
            $table->text('error_message')->nullable();
            $table->foreignId('survey_submission_id')->nullable()->constrained('survey_submissions')->nullOnDelete();
            $table->timestamps();

            $table->unique(['survey_import_batch_id', 'row_number'], 'sir_batch_row_uq');
            $table->index(['survey_import_batch_id', 'status'], 'sir_batch_status_idx');
            $table->index('survey_submission_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_import_rows');
    }
};
