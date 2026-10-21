<?php

declare(strict_types=1);

use App\Models\SurveySubmissionIssue;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            if (! Schema::hasColumn('assessment_sessions', 'registered_participants')) {
                $table->unsignedInteger('registered_participants')->nullable()->after('ends_at');
            }
            if (! Schema::hasColumn('assessment_sessions', 'present_participants')) {
                $table->unsignedInteger('present_participants')->nullable()->after('registered_participants');
            }
            if (! Schema::hasColumn('assessment_sessions', 'is_attendance_matched')) {
                $table->boolean('is_attendance_matched')->nullable()->after('present_participants');
            }
            if (! Schema::hasColumn('assessment_sessions', 'attendance_notes')) {
                $table->text('attendance_notes')->nullable()->after('is_attendance_matched');
            }
            if (! Schema::hasColumn('assessment_sessions', 'attendance_recorded_by')) {
                $table->foreignId('attendance_recorded_by')->nullable()->after('attendance_notes')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('assessment_sessions', 'attendance_recorded_at')) {
                $table->timestamp('attendance_recorded_at')->nullable()->after('attendance_recorded_by');
            }

            $table->index(['name'], 'ase_name_idx');
            $table->index(['delivery_mode', 'is_attendance_matched'], 'ase_mode_att_match_idx');
        });

        Schema::table('survey_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('survey_submissions', 'assessment_date')) {
                $table->date('assessment_date')->nullable()->after('respondent_email');
            }
            if (! Schema::hasColumn('survey_submissions', 'identity_number')) {
                $table->string('identity_number', 50)->nullable()->after('assessment_date');
            }
            if (! Schema::hasColumn('survey_submissions', 'institution')) {
                $table->string('institution')->nullable()->after('identity_number');
            }
            if (! Schema::hasColumn('survey_submissions', 'location')) {
                $table->string('location')->nullable()->after('institution');
            }
            if (! Schema::hasColumn('survey_submissions', 'execution_label')) {
                $table->string('execution_label')->nullable()->after('location');
            }
            if (! Schema::hasColumn('survey_submissions', 'main_proctor_name')) {
                $table->string('main_proctor_name')->nullable()->after('execution_label');
            }
            if (! Schema::hasColumn('survey_submissions', 'facilitator_name')) {
                $table->string('facilitator_name')->nullable()->after('main_proctor_name');
            }
            if (! Schema::hasColumn('survey_submissions', 'age_group')) {
                $table->string('age_group', 60)->nullable()->after('facilitator_name');
            }
            if (! Schema::hasColumn('survey_submissions', 'occupation')) {
                $table->string('occupation', 100)->nullable()->after('age_group');
            }
            if (! Schema::hasColumn('survey_submissions', 'education')) {
                $table->string('education', 100)->nullable()->after('occupation');
            }
            if (! Schema::hasColumn('survey_submissions', 'has_issue')) {
                $table->boolean('has_issue')->default(false)->after('education');
            }

            $table->index(['assessment_session_id', 'respondent_type', 'has_issue'], 'ssu_session_type_issue_idx');
            $table->index(['assessment_date'], 'ssu_assessment_date_idx');
            $table->index(['identity_number'], 'ssu_identity_number_idx');
            $table->index(['institution'], 'ssu_institution_idx');
            $table->index(['main_proctor_name'], 'ssu_main_proctor_idx');
            $table->index(['execution_label'], 'ssu_execution_label_idx');
            $table->index(['respondent_name'], 'ssu_respondent_name_idx');
        });

        if (! Schema::hasTable('survey_submission_issues')) {
            Schema::create('survey_submission_issues', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('survey_submission_id')->constrained('survey_submissions')->cascadeOnDelete();
                $table->foreignId('assessment_session_id')->nullable()->constrained('assessment_sessions')->cascadeOnDelete();
                $table->string('respondent_type', 40);
                $table->boolean('has_issue')->default(true);
                $table->string('issue_handler_name')->nullable();
                $table->text('issue_description')->nullable();
                $table->timestamp('reported_at')->nullable();
                $table->timestamps();

                $table->unique(['survey_submission_id'], 'ssi_submission_unique');
                $table->index(['assessment_session_id', 'has_issue'], 'ssi_session_has_issue_idx');
                $table->index(['respondent_type', 'has_issue'], 'ssi_type_has_issue_idx');
                $table->index(['issue_handler_name'], 'ssi_handler_name_idx');
            });
        }

        // Backfill existing submissions from metadata JSON into normalized columns and issues table
        DB::table('survey_submissions')->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                $meta = is_string($row->metadata) ? (json_decode($row->metadata, true) ?: []) : (is_array($row->metadata) ? $row->metadata : []);
                if ($meta === []) {
                    continue;
                }

                $parsedDate = null;
                if (! empty($meta['assessment_date'])) {
                    try {
                        $parsedDate = Carbon::parse((string) $meta['assessment_date'])->toDateString();
                    } catch (Throwable) {
                        $parsedDate = null;
                    }
                }

                $issueNotes = isset($meta['issue_notes']) ? trim((string) $meta['issue_notes']) : '';
                $issueProctor = isset($meta['issue_proctor']) ? trim((string) $meta['issue_proctor']) : '';
                $hasMeaningfulIssue = SurveySubmissionIssue::isMeaningfulIssueDescription($issueNotes);

                DB::table('survey_submissions')->where('id', $row->id)->update([
                    'assessment_date' => $parsedDate,
                    'identity_number' => isset($meta['identity_number']) ? substr(trim((string) $meta['identity_number']), 0, 50) : null,
                    'institution' => isset($meta['institution']) ? substr(trim((string) $meta['institution']), 0, 255) : null,
                    'location' => isset($meta['location']) ? substr(trim((string) $meta['location']), 0, 255) : null,
                    'execution_label' => isset($meta['pelaksana'])
                        ? substr(trim((string) $meta['pelaksana']), 0, 255)
                        : (isset($meta['execution_type']) ? substr(trim((string) $meta['execution_type']), 0, 255) : null),
                    'main_proctor_name' => isset($meta['main_proctor']) ? substr(trim((string) $meta['main_proctor']), 0, 255) : null,
                    'facilitator_name' => isset($meta['facilitator']) ? substr(trim((string) $meta['facilitator']), 0, 255) : null,
                    'age_group' => isset($meta['age_group']) ? substr(trim((string) $meta['age_group']), 0, 60) : null,
                    'occupation' => isset($meta['occupation']) ? substr(trim((string) $meta['occupation']), 0, 100) : null,
                    'education' => isset($meta['education']) ? substr(trim((string) $meta['education']), 0, 100) : null,
                    'has_issue' => $hasMeaningfulIssue,
                ]);

                if ($hasMeaningfulIssue) {
                    DB::table('survey_submission_issues')->updateOrInsert(
                        ['survey_submission_id' => $row->id],
                        [
                            'assessment_session_id' => $row->assessment_session_id,
                            'respondent_type' => $row->respondent_type ?: 'peserta',
                            'has_issue' => true,
                            'issue_handler_name' => $issueProctor !== '' ? $issueProctor : (isset($meta['main_proctor']) ? trim((string) $meta['main_proctor']) : null),
                            'issue_description' => $issueNotes,
                            'reported_at' => $row->submitted_at ?? now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                    );
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_submission_issues');

        Schema::table('survey_submissions', function (Blueprint $table): void {
            $table->dropIndex('ssu_session_type_issue_idx');
            $table->dropIndex('ssu_assessment_date_idx');
            $table->dropIndex('ssu_identity_number_idx');
            $table->dropIndex('ssu_institution_idx');
            $table->dropIndex('ssu_main_proctor_idx');
            $table->dropIndex('ssu_execution_label_idx');
            $table->dropIndex('ssu_respondent_name_idx');

            $table->dropColumn([
                'assessment_date',
                'identity_number',
                'institution',
                'location',
                'execution_label',
                'main_proctor_name',
                'facilitator_name',
                'age_group',
                'occupation',
                'education',
                'has_issue',
            ]);
        });

        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->dropIndex('ase_name_idx');
            $table->dropIndex('ase_mode_att_match_idx');
            $table->dropConstrainedForeignId('attendance_recorded_by');
            $table->dropColumn([
                'registered_participants',
                'present_participants',
                'is_attendance_matched',
                'attendance_notes',
                'attendance_recorded_at',
            ]);
        });
    }
};
