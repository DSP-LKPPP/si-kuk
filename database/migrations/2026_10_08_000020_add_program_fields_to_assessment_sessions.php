<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->foreignId('questionnaire_type_id')->nullable()->after('id')->constrained('questionnaire_types')->nullOnDelete();
            $table->foreignId('questionnaire_level_id')->nullable()->after('questionnaire_type_id')->constrained('questionnaire_levels')->nullOnDelete();
            $table->string('delivery_mode', 30)->default('ujian_daerah')->after('status');
            $table->string('location')->nullable()->after('description');
            $table->unsignedInteger('participant_target')->nullable()->after('ends_at');
            $table->unsignedInteger('participant_present')->nullable()->after('participant_target');
            $table->unsignedInteger('participant_absent')->nullable()->after('participant_present');
            $table->timestamp('attendance_recorded_at')->nullable()->after('participant_absent');
            $table->foreignId('attendance_recorded_by')->nullable()->after('attendance_recorded_at')->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('attendance_recorded_by')->constrained('users')->nullOnDelete();

            $table->index(['questionnaire_type_id', 'questionnaire_level_id'], 'ase_questionnaire_type_level_idx');
            $table->index(['delivery_mode', 'status'], 'ase_mode_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->dropIndex('ase_mode_status_idx');
            $table->dropIndex('ase_questionnaire_type_level_idx');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('attendance_recorded_by');
            $table->dropColumn(['attendance_recorded_at', 'participant_absent', 'participant_present', 'participant_target', 'location', 'delivery_mode']);
            $table->dropConstrainedForeignId('questionnaire_level_id');
            $table->dropConstrainedForeignId('questionnaire_type_id');
        });
    }
};
