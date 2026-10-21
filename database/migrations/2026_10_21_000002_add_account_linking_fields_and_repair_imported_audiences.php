<?php

declare(strict_types=1);

use App\Models\SurveyForm;
use App\Models\SurveySubmission;
use App\Services\SurveyResultImportService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'identity_number')) {
                $table->string('identity_number', 50)->nullable()->after('email');
                $table->index(['identity_number'], 'users_identity_number_idx');
            }
            if (! Schema::hasColumn('users', 'institution')) {
                $table->string('institution')->nullable()->after('identity_number');
                $table->index(['institution'], 'users_institution_idx');
            }
        });

        Schema::table('survey_submissions', function (Blueprint $table): void {
            $table->index(['respondent_type', 'user_id'], 'ssu_type_user_idx');
        });

        // Repair forms and submissions that were misclassified as 'peserta' when importing Pengawas / Penyelenggara
        $forms = SurveyForm::query()->with('versions')->get();
        $touchedSessionIds = [];

        foreach ($forms as $form) {
            $lowerName = Str::lower($form->name);
            $correctAudience = null;

            if (str_contains($lowerName, 'penyelenggara') || str_contains($lowerName, 'pelaksana')) {
                $correctAudience = 'pelaksana';
            } elseif (str_contains($lowerName, 'pengawas')) {
                $correctAudience = 'pengawas';
            }

            if ($correctAudience !== null && $form->audience !== $correctAudience) {
                $form->update(['audience' => $correctAudience]);
            }

            $effectiveAudience = $correctAudience ?? $form->audience;
            if (! in_array($effectiveAudience, ['pengawas', 'pelaksana'], true)) {
                continue;
            }

            $versionIds = $form->versions->pluck('id')->all();
            if ($versionIds === []) {
                continue;
            }

            $submissions = SurveySubmission::query()
                ->whereIn('survey_form_version_id', $versionIds)
                ->get();

            foreach ($submissions as $sub) {
                $updates = [];
                if ($sub->respondent_type !== $effectiveAudience) {
                    $updates['respondent_type'] = $effectiveAudience;
                }

                $meta = is_array($sub->metadata) ? $sub->metadata : [];
                if ($effectiveAudience === 'pengawas' && empty($sub->respondent_name)) {
                    $proctorName = $sub->main_proctor_name ?: ($meta['main_proctor'] ?? null);
                    if (! empty($proctorName)) {
                        $updates['respondent_name'] = (string) $proctorName;
                    }
                } elseif ($effectiveAudience === 'pelaksana' && empty($sub->respondent_name)) {
                    $organizerName = $sub->execution_label ?: ($meta['pelaksana'] ?? null);
                    if (! empty($organizerName)) {
                        $updates['respondent_name'] = (string) $organizerName;
                    }
                }

                if ($updates !== []) {
                    $sub->update($updates);
                    if ($sub->issue && $sub->issue->respondent_type !== $effectiveAudience) {
                        $sub->issue->update(['respondent_type' => $effectiveAudience]);
                    }
                }

                if ($sub->assessment_session_id) {
                    $touchedSessionIds[(int) $sub->assessment_session_id] = true;
                }
            }
        }

        foreach (array_keys($touchedSessionIds) as $sessionId) {
            SurveyResultImportService::syncAssessmentSessionFromSubmissions((int) $sessionId);
        }
    }

    public function down(): void
    {
        Schema::table('survey_submissions', function (Blueprint $table): void {
            $table->dropIndex('ssu_type_user_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'institution')) {
                $table->dropIndex('users_institution_idx');
                $table->dropColumn('institution');
            }
            if (Schema::hasColumn('users', 'identity_number')) {
                $table->dropIndex('users_identity_number_idx');
                $table->dropColumn('identity_number');
            }
        });
    }
};
