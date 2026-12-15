<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SurveyForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'assessment_session_id', 'survey_cluster_scheme_id', 'code', 'name', 'description', 'audience',
        'allow_guest', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'allow_guest' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function clusterScheme(): BelongsTo
    {
        return $this->belongsTo(SurveyClusterScheme::class, 'survey_cluster_scheme_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SurveyFormVersion::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(SurveyFormActivityLog::class);
    }
}
