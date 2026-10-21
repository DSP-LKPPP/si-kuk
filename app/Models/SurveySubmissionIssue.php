<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveySubmissionIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_submission_id',
        'assessment_session_id',
        'respondent_type',
        'has_issue',
        'issue_handler_name',
        'issue_description',
        'reported_at',
    ];

    protected function casts(): array
    {
        return [
            'has_issue' => 'boolean',
            'reported_at' => 'datetime',
        ];
    }

    public function submission()
    {
        return $this->belongsTo(SurveySubmission::class, 'survey_submission_id');
    }

    public function assessmentSession()
    {
        return $this->belongsTo(AssessmentSession::class, 'assessment_session_id');
    }

    /**
     * Determine whether a raw issue note represents a real issue rather than "Tidak ada" / "-".
     */
    public static function isMeaningfulIssueDescription(?string $text): bool
    {
        $clean = trim((string) $text);
        if ($clean === '') {
            return false;
        }

        $normalized = strtolower((string) preg_replace('/[^a-z0-9\s]+/i', ' ', $clean));
        $normalized = trim((string) preg_replace('/\s+/', ' ', $normalized));

        if ($normalized === '' || strlen($normalized) <= 1) {
            return false;
        }

        $nonIssuePhrases = [
            'tidak',
            'tidak ada',
            'tdk ada',
            'tidak ada kendala',
            'tdk ada kendala',
            'tidak terkendala',
            'belum ada',
            'belum ada kendala',
            'nihil',
            'none',
            'no',
            'aman',
            'lancar',
            'alhamdulillah lancar',
            'berjalan lancar',
            'sudah baik',
            'baik',
            'clear',
            'ok',
            'oke',
        ];

        return ! in_array($normalized, $nonIssuePhrases, true);
    }
}
