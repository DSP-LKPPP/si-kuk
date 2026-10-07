<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveySubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_form_version_id', 'assessment_session_id', 'survey_access_link_id',
        'user_id', 'respondent_type', 'respondent_name', 'respondent_email',
        'status', 'completion_percentage', 'started_at', 'submitted_at',
        'voided_at', 'void_reason', 'metadata',
    ];

    protected function casts(): array
    {
        return [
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
        return $this->belongsTo(SurveyAccessLink::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function answers()
    {
        return $this->hasMany(SurveyAnswer::class);
    }
}
