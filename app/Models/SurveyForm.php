<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Assessment\TukType;
use App\Support\LevelOneClusterCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SurveyForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'assessment_session_id', 'survey_cluster_scheme_id', 'questionnaire_level_id', 'tuk_types', 'code', 'name', 'description', 'audience',
        'allow_guest', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tuk_types' => 'array',
            'allow_guest' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Template milik satu program mengikuti level dan TUK program itu. Memilih semua jenis TUK disimpan
     * sebagai null, sama dengan template yang berlaku umum.
     */
    protected static function booted(): void
    {
        static::saving(function (self $form): void {
            if ($form->assessment_session_id !== null) {
                $form->questionnaire_level_id = null;
                $form->tuk_types = null;

                return;
            }

            $tukTypes = array_values(array_intersect(array_column(TukType::cases(), 'value'), $form->tuk_types ?? []));
            $form->tuk_types = in_array(count($tukTypes), [0, count(TukType::cases())], true) ? null : $tukTypes;
        });
    }

    public function questionnaireLevel(): BelongsTo
    {
        return $this->belongsTo(QuestionnaireLevel::class);
    }

    /**
     * Template tanpa level mengikuti level kelompok klusternya, lalu dianggap milik Level 1.
     */
    public function levelCode(): string
    {
        return $this->questionnaireLevel?->code ?? $this->clusterScheme?->level?->code ?? LevelOneClusterCatalog::LEVEL_CODE;
    }

    public function servesTuk(?string $deliveryMode): bool
    {
        return $this->tuk_types === null || array_intersect(TukType::equivalentsOf($deliveryMode), $this->tuk_types) !== [];
    }

    public function tukLabel(): string
    {
        return $this->tuk_types === null
            ? 'Semua jenis TUK'
            : implode(', ', array_map(TukType::labelFor(...), $this->tuk_types));
    }

    /**
     * Ujian yang memakai template ini, misalnya "Level 1 · TUK Mandiri".
     */
    public function usageLabel(): string
    {
        if ($this->assessment_session_id !== null) {
            return 'Khusus '.($this->assessmentSession?->name ?? 'satu kegiatan');
        }

        return $this->levelLabel().' · '.$this->tukLabel();
    }

    public function levelLabel(): string
    {
        return ($this->questionnaireLevel ?? $this->clusterScheme?->level)?->shortName() ?? 'Level 1';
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

    public function latestVersion(): HasOne
    {
        return $this->hasOne(SurveyFormVersion::class)->ofMany('version', 'max');
    }

    public function publishedVersion(): HasOne
    {
        return $this->hasOne(SurveyFormVersion::class)->ofMany(['version' => 'max'], fn (Builder $versions): Builder => $versions->where('status', 'published'));
    }

    public function submissions(): HasManyThrough
    {
        return $this->hasManyThrough(SurveySubmission::class, SurveyFormVersion::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(SurveyFormActivityLog::class);
    }
}
