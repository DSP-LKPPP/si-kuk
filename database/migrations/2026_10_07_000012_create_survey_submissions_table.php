<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_form_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('survey_access_link_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('respondent_type', 40);
            $table->string('respondent_name')->nullable();
            $table->string('respondent_email')->nullable();
            $table->string('status', 30)->default('draft');
            $table->unsignedTinyInteger('completion_percentage')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['survey_form_version_id', 'status'], 'ssu_version_status_idx');
            $table->index(['assessment_session_id', 'respondent_type', 'status'], 'ssu_session_type_status_idx');
            $table->index(['user_id', 'status'], 'ssu_user_status_idx');
            $table->index(['respondent_email', 'status'], 'ssu_email_status_idx');
            $table->index(['submitted_at', 'status'], 'ssu_submitted_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_submissions');
    }
};
