<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'questionnaire_type_id', 'questionnaire_level_id', 'code', 'name', 'description', 'location',
        'status', 'delivery_mode', 'starts_at', 'ends_at',
        'created_by', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function questionnaireType()
    {
        return $this->belongsTo(QuestionnaireType::class, 'questionnaire_type_id');
    }

    public function questionnaireLevel()
    {
        return $this->belongsTo(QuestionnaireLevel::class, 'questionnaire_level_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'assessment_session_members')
            ->withPivot(['role', 'assigned_by'])
            ->withTimestamps();
    }

    public function pelaksana()
    {
        return $this->members()->wherePivot('role', 'pelaksana');
    }

    public function pengawas()
    {
        return $this->members()->wherePivot('role', 'pengawas');
    }

    public function forms()
    {
        return $this->hasMany(SurveyForm::class);
    }

    public function accessLinks()
    {
        return $this->hasMany(SurveyAccessLink::class);
    }

    public function submissions()
    {
        return $this->hasMany(SurveySubmission::class);
    }
}
