<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class SurveyFormVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_form_id', 'version', 'status', 'published_at',
        'published_by', 'change_summary',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function form()
    {
        return $this->belongsTo(SurveyForm::class, 'survey_form_id');
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function sections()
    {
        return $this->hasMany(SurveySection::class)->orderBy('sort_order');
    }

    public function questions(): HasManyThrough
    {
        return $this->hasManyThrough(SurveyQuestion::class, SurveySection::class);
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
