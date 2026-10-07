<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_answer_options', function (Blueprint $table): void {
            $table->foreignId('survey_answer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('survey_option_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->primary(['survey_answer_id', 'survey_option_id']);
            $table->index('survey_option_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_answer_options');
    }
};
