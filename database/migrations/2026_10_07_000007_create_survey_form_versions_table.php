<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_form_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_form_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status', 30)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('change_summary')->nullable();
            $table->timestamps();

            $table->unique(['survey_form_id', 'version'], 'sfv_form_version_uq');
            $table->index(['survey_form_id', 'status'], 'sfv_form_status_idx');
            $table->index(['published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_form_versions');
    }
};
