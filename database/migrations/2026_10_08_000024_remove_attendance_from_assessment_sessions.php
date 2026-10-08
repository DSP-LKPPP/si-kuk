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
            $table->dropConstrainedForeignId('attendance_recorded_by');
            $table->dropColumn([
                'participant_target',
                'participant_present',
                'participant_absent',
                'attendance_recorded_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->unsignedInteger('participant_target')->nullable();
            $table->unsignedInteger('participant_present')->nullable();
            $table->unsignedInteger('participant_absent')->nullable();
            $table->timestamp('attendance_recorded_at')->nullable();
            $table->foreignId('attendance_recorded_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }
};
