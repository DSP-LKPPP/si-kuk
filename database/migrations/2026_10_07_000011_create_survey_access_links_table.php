<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_access_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_form_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('respondent_type', 40);
            $table->string('label');
            $table->string('token_hash', 64)->unique();
            $table->string('token_prefix', 16)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('max_submissions')->nullable();
            $table->unsignedInteger('submission_count')->default(0);
            $table->timestamps();

            $table->index(['assessment_session_id', 'respondent_type', 'is_active'], 'sal_session_type_active_idx');
            $table->index(['survey_form_version_id', 'respondent_type'], 'sal_version_type_idx');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_access_links');
    }
};
