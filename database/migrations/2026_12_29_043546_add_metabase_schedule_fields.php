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
            $table->string('exam_scheme', 20)->nullable()->after('questionnaire_level_id')->index('ase_exam_scheme_idx');
        });

        Schema::table('api_assessment_session_mappings', function (Blueprint $table): void {
            $table->json('payload')->nullable()->after('external_status');
        });

        Schema::table('assessment_session_members', function (Blueprint $table): void {
            $table->string('external_id', 100)->nullable()->after('user_id');
            $table->unique(['assessment_session_id', 'external_id', 'role'], 'asm_session_external_role_unique');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_session_members', function (Blueprint $table): void {
            // Foreign key assessment_session_id tetap terlayani oleh asm_session_user_role_unique.
            $table->dropUnique('asm_session_external_role_unique');
            $table->dropColumn('external_id');
        });

        Schema::table('api_assessment_session_mappings', function (Blueprint $table): void {
            $table->dropColumn('payload');
        });

        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->dropIndex('ase_exam_scheme_idx');
            $table->dropColumn('exam_scheme');
        });
    }
};
