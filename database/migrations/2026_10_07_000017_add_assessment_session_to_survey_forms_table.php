<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('survey_forms', function (Blueprint $table): void {
            $table->foreignId('assessment_session_id')->nullable()->after('assessment_type_id')->constrained('assessment_sessions')->nullOnDelete();
            $table->index(['assessment_session_id', 'audience', 'is_active'], 'sfo_program_audience_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('survey_forms', function (Blueprint $table): void {
            $table->dropIndex('sfo_program_audience_active_idx');
            $table->dropConstrainedForeignId('assessment_session_id');
        });
    }
};
