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
        $legacyLevelId = QuestionnaireLevel::query()->where('code', self::legacyLevelCode($scheme))->value('id');

        return $query->where(fn (Builder $batch): Builder => $batch
            ->where('options->exam_scheme', $scheme)
            ->when(
                $legacyLevelId,
                fn (Builder $batch, mixed $levelId): Builder => $batch->orWhere(fn (Builder $legacy): Builder => $legacy
                    ->whereNull('options->exam_scheme')
                    ->where('options->questionnaire_level_id', (int) $levelId)),
            ));
    }

    private static function legacyLevelCode(string $scheme): string
    {
        return $scheme === ExamScheme::LevelOne->value ? ExamScheme::LevelOne->levelCode() : $scheme;
    }

    /**
     * Jumlah batch untuk beberapa skema sekaligus, dengan aturan yang sama seperti scopeForExamScheme().
     *
     * @param  Builder<SurveyImportBatch>  $query
     * @param  list<string>  $schemes
     * @return array<string, int> jumlah per skema
     */
    public static function countByExamScheme(Builder $query, array $schemes): array
    {
        $levelIds = QuestionnaireLevel::query()->pluck('id', 'code');
        $groups = (clone $query)->reorder()->toBase()
            ->select(['options->exam_scheme as scheme', 'options->questionnaire_level_id as level_id'])
            ->selectRaw('COUNT(*) as total')
            ->groupBy('options->exam_scheme', 'options->questionnaire_level_id')
            ->get();

        return collect($schemes)->mapWithKeys(fn (string $scheme): array => [$scheme => (int) $groups
            ->filter(fn (object $group): bool => in_array($group->scheme, [null, 'null'], true)
                ? (int) $group->level_id === (int) ($levelIds[self::legacyLevelCode($scheme)] ?? -1)
                : $group->scheme === $scheme)
            ->sum('total')])->all();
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
