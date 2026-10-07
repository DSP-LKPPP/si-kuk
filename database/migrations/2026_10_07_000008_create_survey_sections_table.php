<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_form_version_id')->constrained()->cascadeOnDelete();
            $table->string('code', 80);
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['survey_form_version_id', 'code'], 'sse_version_code_uq');
            $table->index(['survey_form_version_id', 'sort_order'], 'sse_version_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_sections');
    }
};
