<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Assessment\ExamScheme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyImportBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'uploaded_by', 'original_filename', 'disk', 'path', 'status',
        'total_rows', 'processed_rows', 'success_rows', 'failed_rows',
        'started_at', 'finished_at', 'error_summary', 'options',
    ];

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'processed_rows' => 'integer',
            'success_rows' => 'integer',
            'failed_rows' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'options' => 'array',
        ];
    }

    /**
     * Batch lama hanya menyimpan level, jadi dicocokkan lewat levelnya.
     */
    public function scopeForExamScheme(Builder $query, string $scheme): Builder
    {
        $legacyLevelCode = $scheme === ExamScheme::LevelOne->value ? ExamScheme::LevelOne->levelCode() : $scheme;

        return $query->where(fn (Builder $batch): Builder => $batch
            ->where('options->exam_scheme', $scheme)
            ->when(
                QuestionnaireLevel::query()->where('code', $legacyLevelCode)->value('id'),
                fn (Builder $batch, mixed $levelId): Builder => $batch->orWhere(fn (Builder $legacy): Builder => $legacy
                    ->whereNull('options->exam_scheme')
                    ->where('options->questionnaire_level_id', (int) $levelId)),
            ));
    }

    public function examSchemeLabel(): ?string
    {
        $scheme = $this->options['exam_scheme'] ?? null;

        if (blank($scheme) && filled($this->options['questionnaire_level_id'] ?? null)) {
            $levelCode = QuestionnaireLevel::query()->whereKey($this->options['questionnaire_level_id'])->value('code');
            $scheme = $levelCode === ExamScheme::LevelOne->levelCode() ? ExamScheme::LevelOne->value : $levelCode;
        }

        return filled($scheme) ? ExamScheme::labelFor($scheme) : null;
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function rows()
    {
        return $this->hasMany(SurveyImportRow::class);
    }
}
