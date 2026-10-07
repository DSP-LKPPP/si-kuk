<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_levels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_type_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['assessment_type_id', 'code'], 'ale_type_code_uq');
            $table->index(['assessment_type_id', 'is_active', 'sort_order'], 'ale_type_active_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_levels');
    }
};
