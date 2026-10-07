<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_section_id')->constrained()->cascadeOnDelete();
            $table->string('code', 100);
            $table->string('type', 40);
            $table->text('label');
            $table->text('help_text')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('config')->nullable();
            $table->timestamps();

            $table->unique(['survey_section_id', 'code'], 'squ_section_code_uq');
            $table->index(['survey_section_id', 'sort_order'], 'squ_section_sort_idx');
            $table->index(['type', 'is_required'], 'squ_type_required_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_questions');
    }
};
