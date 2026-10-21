<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_question_id', 'value', 'label', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function question()
    {
        return $this->belongsTo(SurveyQuestion::class, 'survey_question_id');
    }

    public function answers()
    {
        return $this->belongsToMany(
            SurveyAnswer::class,
            'survey_answer_options',
            'survey_option_id',
            'survey_answer_id'
        )->withTimestamps();
    }
}
