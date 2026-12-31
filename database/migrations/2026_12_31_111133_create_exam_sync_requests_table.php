<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sync_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('respondent_type', 40);
            $table->string('exam_scheme', 20);
            $table->string('delivery_mode', 40);
            $table->date('exam_date');
            $table->string('organizer_name');
            $table->string('identity_number', 50);
            $table->string('status', 20)->default('pending');
            $table->foreignId('survey_submission_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assessment_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('last_result', 20)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('last_attempted_at')->nullable();
            $table->timestamp('user_attempted_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'exam_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_sync_requests');
    }
};
