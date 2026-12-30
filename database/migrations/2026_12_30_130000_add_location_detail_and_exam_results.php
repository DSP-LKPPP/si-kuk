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
            $table->string('location_detail')->nullable()->after('location');
        });

        Schema::table('assessment_session_members', function (Blueprint $table): void {
            $table->string('exam_number', 60)->nullable()->after('attendance_status');
            $table->decimal('exam_score', 6, 2)->nullable()->after('exam_number');
            $table->string('exam_result', 30)->nullable()->after('exam_score');
            $table->boolean('is_exam_result_published')->nullable()->after('exam_result');
            $table->string('certificate_number', 100)->nullable()->after('is_exam_result_published');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_session_members', function (Blueprint $table): void {
            $table->dropColumn(['exam_number', 'exam_score', 'exam_result', 'is_exam_result_published', 'certificate_number']);
        });

        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->dropColumn('location_detail');
        });
    }
};
