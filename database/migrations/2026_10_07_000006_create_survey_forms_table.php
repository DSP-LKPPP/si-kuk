<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_forms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('audience', 40);
            $table->boolean('allow_guest')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['assessment_type_id', 'audience', 'is_active'], 'sfo_type_audience_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_forms');
    }
};
