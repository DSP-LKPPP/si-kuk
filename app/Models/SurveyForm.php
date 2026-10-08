<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SurveyForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'assessment_type_id', 'assessment_session_id', 'code', 'name', 'description', 'audience',
        'allow_guest', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'allow_guest' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function assessmentSession()
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function assessmentType()
    {
        return $this->belongsTo(AssessmentType::class);
    }

    public function versions()
    {
        return $this->hasMany(SurveyFormVersion::class);
    }
}
