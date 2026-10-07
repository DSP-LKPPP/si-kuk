<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('survey_question_id')->constrained()->restrictOnDelete();
            $table->text('value_text')->nullable();
            $table->decimal('value_number', 20, 6)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->dateTime('value_datetime')->nullable();
            $table->json('value_json')->nullable();
            $table->timestamps();

            $table->unique(['survey_submission_id', 'survey_question_id'], 'san_submission_question_uq');
            $table->index(['survey_question_id', 'value_number'], 'san_question_number_idx');
            $table->index(['survey_question_id', 'value_date'], 'san_question_date_idx');
            $table->index(['survey_question_id', 'value_datetime'], 'san_question_datetime_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_answers');
    }
};
