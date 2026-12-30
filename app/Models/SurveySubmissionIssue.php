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

    /**
     * Setiap nama penangan, dari kuesioner maupun import, tercatat di daftar Tim Penanganan Kendala.
     */
    protected static function booted(): void
    {
        static::saving(function (self $issue): void {
            if (blank($issue->issue_handler_name)) {
                $issue->issue_handler_id = null;
            } elseif ($issue->issue_handler_id === null || $issue->isDirty('issue_handler_name')) {
                $handler = IssueHandler::resolve($issue->issue_handler_name, $issue->assessmentSession);
                $issue->issue_handler_id = $handler->id;
                $issue->issue_handler_name = $handler->name;
            }
        });
    }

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

    public function handler()
    {
        return $this->belongsTo(IssueHandler::class, 'issue_handler_id');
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
