<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SurveySubmission extends Model
{
    use HasFactory;

    /**
     * Diisi sebelum data ujiannya tersedia. Status ini tidak dihitung laporan mana pun; menjadi "submitted"
     * setelah terhubung ke ujiannya.
     */
    public const STATUS_AWAITING_EXAM = 'awaiting_exam';

    protected static function booted(): void
    {
        static::addGlobalScope('operator_questionnaire_levels', function (Builder $query): void {
            $user = auth()->user();
            if ($user?->isLevelScopedOperator()) {
                // Batas levelnya sudah diterapkan oleh scope yang sama di AssessmentSession.
                $query->whereIn($query->qualifyColumn('assessment_session_id'), AssessmentSession::query()->select('assessment_sessions.id'));
            }
        });

        static::saved(function (SurveySubmission $submission): void {
            $submission->syncParticipantMember();
        });
    }

    protected $fillable = [
        'survey_form_version_id', 'assessment_session_id', 'survey_access_link_id',
        'user_id', 'respondent_type', 'respondent_name', 'respondent_email',
        'assessment_date', 'identity_number', 'institution', 'location',
        'execution_label', 'main_proctor_name', 'facilitator_name',
        'age_group', 'occupation', 'education', 'has_issue',
        'status', 'completion_percentage', 'started_at', 'submitted_at',
        'voided_at', 'void_reason', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'has_issue' => 'boolean',
            'completion_percentage' => 'integer',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'voided_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function formVersion()
    {
        return $this->belongsTo(SurveyFormVersion::class, 'survey_form_version_id');
    }

    public function assessmentSession()
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function accessLink()
    {
        return $this->belongsTo(SurveyAccessLink::class, 'survey_access_link_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function answers()
    {
        return $this->hasMany(SurveyAnswer::class);
    }

    public function issue()
    {
        return $this->hasOne(SurveySubmissionIssue::class, 'survey_submission_id');
    }

    private function syncParticipantMember(): void
    {
        if ($this->respondent_type !== 'peserta' || $this->assessment_session_id === null) {
            return;
        }

        $identityNumber = trim((string) $this->identity_number);
        $email = Str::lower(trim((string) $this->respondent_email));
        $identifiers = array_filter([
            $this->user_id ? ['user_id', $this->user_id] : null,
            $identityNumber !== '' ? ['identity_number', $identityNumber] : null,
            $email !== '' ? ['email', $email] : null,
        ]);

        if ($identifiers === []) {
            return;
        }

        $member = AssessmentSessionMember::query()
            ->where('assessment_session_id', $this->assessment_session_id)
            ->where('role', 'peserta')
            ->where(function ($query) use ($identifiers): void {
                foreach ($identifiers as [$column, $value]) {
                    if ($column === 'email') {
                        $query->orWhereRaw('LOWER(email) = ?', [$value]);
                    } else {
                        $query->orWhere($column, $value);
                    }
                }
            })
            ->first();

        if (! $member) {
            $member = new AssessmentSessionMember([
                'assessment_session_id' => $this->assessment_session_id,
                'role' => 'peserta',
            ]);
        }

        $member->fill([
            'user_id' => $member->user_id ?: $this->user_id,
            'identity_number' => $member->identity_number ?: ($identityNumber ?: null),
            'email' => $member->email ?: ($email ?: null),
            'full_name' => $member->full_name ?: ($this->respondent_name ?: null),
            'attendance_status' => in_array($this->status, ['submitted', 'completed'], true) && ! $member->missedExam()
                ? 'hadir'
                : $member->attendance_status,
        ])->save();
    }
}
