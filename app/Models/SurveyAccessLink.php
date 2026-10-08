<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyAccessLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_form_version_id', 'assessment_session_id', 'respondent_type',
        'label', 'token_hash', 'token_prefix', 'is_active', 'requires_login', 'expires_at',
        'max_submissions', 'submission_count',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'requires_login' => 'boolean',
            'expires_at' => 'datetime',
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

    public function submissions()
    {
        return $this->hasMany(SurveySubmission::class);
    }
}
