<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('survey_form_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_form_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assessment_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('survey_form_name');
            $table->string('actor_name');
            $table->string('actor_role')->nullable();
            $table->string('event', 60);
            $table->string('subject_type', 80);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->unsignedInteger('version')->nullable();
            $table->text('summary');
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['survey_form_id', 'created_at'], 'sfal_form_created_idx');
            $table->index(['assessment_session_id', 'created_at'], 'sfal_session_created_idx');
            $table->index('created_at', 'sfal_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('survey_form_activity_logs');
    }
};
