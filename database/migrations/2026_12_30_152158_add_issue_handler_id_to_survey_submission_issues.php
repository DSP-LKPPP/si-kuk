<?php

declare(strict_types=1);

use App\Models\SurveySubmissionIssue;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('survey_submission_issues', function (Blueprint $table): void {
            $table->foreignId('issue_handler_id')->nullable()->after('issue_handler_name')->constrained()->nullOnDelete();
        });

        // Nama yang sudah tercatat ikut masuk daftar; penyimpanan model yang mencocokkannya.
        SurveySubmissionIssue::query()->whereNotNull('issue_handler_name')->where('issue_handler_name', '!=', '')
            ->eachById(fn (SurveySubmissionIssue $issue): bool => $issue->save());
    }

    public function down(): void
    {
        Schema::table('survey_submission_issues', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('issue_handler_id');
        });
    }
};
