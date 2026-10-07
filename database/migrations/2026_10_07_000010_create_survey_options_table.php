<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_question_id')->constrained()->cascadeOnDelete();
            $table->string('value', 191);
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['survey_question_id', 'value'], 'sop_question_value_uq');
            $table->index(['survey_question_id', 'sort_order'], 'sop_question_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_options');
    }
};
