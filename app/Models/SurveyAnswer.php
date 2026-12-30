<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_submission_id', 'survey_question_id', 'value_text',
        'value_number', 'value_boolean', 'value_date', 'value_datetime',
        'value_json',
    ];

    protected function casts(): array
    {
        return [
            'value_number' => 'decimal:6',
            'value_boolean' => 'boolean',
            'value_date' => 'date',
            'value_datetime' => 'datetime',
            'value_json' => 'array',
        ];
    }

    /**
     * Catatan yang menyertai jawaban pilihan tunggal (lihat ChoiceNote).
     */
    public function note(): ?string
    {
        $note = is_array($this->value_json) ? ($this->value_json['note'] ?? null) : null;

        return is_string($note) && trim($note) !== '' ? trim($note) : null;
    }

    public function submission()
    {
        return $this->belongsTo(SurveySubmission::class, 'survey_submission_id');
    }

    public function question()
    {
        return $this->belongsTo(SurveyQuestion::class, 'survey_question_id');
    }

    public function options()
    {
        return $this->belongsToMany(
            SurveyOption::class,
            'survey_answer_options',
            'survey_answer_id',
            'survey_option_id'
        )->withTimestamps();
    }
}
