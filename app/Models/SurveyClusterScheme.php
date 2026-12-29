<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SurveyClusterSchemeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Skema kluster: kumpulan kluster penilaian untuk satu jenis responden (dan opsional satu level),
 * mis. "Level 1 – Peserta". Template memilih skema, lalu tiap pertanyaan memilih kluster di skema tersebut.
 *
 * settings (JSON):
 * - report: teks panel laporan {overline, title, subtitle, sheet, cluster_metric, cluster_formula}
 * - answer_weights: bobot jawaban berlabel untuk butir skala, mis. {"setuju": 3}
 * - catalog: butir rujukan untuk saran kluster otomatis
 *   [{code, order, cluster, label, aliases?, scoring, expected?, cluster_label?}]
 */
class SurveyClusterScheme extends Model
{
    /** @use HasFactory<SurveyClusterSchemeFactory> */
    use HasFactory;

    /** Nomor rincian laporan memakai nomor butir kluster. */
    public const NUMBERING_ITEM = 'item';

    /** Nomor rincian laporan diulang dari 1 pada tiap bagian pertanyaan. */
    public const NUMBERING_SECTION = 'section';

    public const AUDIENCES = [
        'peserta' => 'Peserta',
        'pengawas' => 'Pengawas',
        'pelaksana' => 'Penyelenggara (PUK)',
        'asesor' => 'Asesor',
        'tim_layanan' => 'Tim Layanan',
    ];

    /**
     * Skala setuju bawaan untuk butir skala yang dijawab dengan label (pilihan/kisi).
     *
     * @var array<string, int>
     */
    public const DEFAULT_ANSWER_WEIGHTS = [
        'sangat tidak setuju' => 1,
        'tidak setuju' => 2,
        'setuju' => 3,
        'sangat setuju' => 4,
    ];

    protected $fillable = [
        'code', 'name', 'audience', 'questionnaire_level_id', 'scale_max',
        'numbering', 'description', 'settings', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'scale_max' => 'integer',
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Kode dibuat sekali saat data dibuat dan tidak ikut berubah ketika nama diubah,
     * karena laporan mengenali skema lewat kode ini.
     */
    protected static function booted(): void
    {
        static::creating(function (SurveyClusterScheme $scheme): void {
            if (blank($scheme->code)) {
                $scheme->code = self::uniqueCode((string) $scheme->name);
            }
        });
    }

    private static function uniqueCode(string $name): string
    {
        $base = Str::limit(Str::slug(str_replace(['–', '—'], ' ', $name), '_'), 70, '') ?: 'kluster_pertanyaan';
        $code = $base;

        for ($suffix = 2; self::query()->where('code', $code)->exists(); $suffix++) {
            $code = $base.'_'.$suffix;
        }

        return $code;
    }

    /**
     * Nama yang disarankan dari pilihan kuesioner dan pengisi, mis. "Level 1 – Peserta".
     */
    public static function suggestedName(?QuestionnaireLevel $level, ?string $audience): ?string
    {
        $audienceLabel = self::AUDIENCES[$audience] ?? null;

        if ($audienceLabel === null) {
            return null;
        }

        return ($level?->shortName() ?? 'Semua kuesioner').' – '.$audienceLabel;
    }

    public function levelLabel(): string
    {
        return $this->level?->shortName() ?? 'Semua kuesioner';
    }

    public function audienceLabel(): string
    {
        return self::AUDIENCES[$this->audience] ?? (string) $this->audience;
    }

    /**
     * Menambahkan clustered_questions_count dan unclustered_questions_count (hanya pilihan/skala)
     * dari versi terbaru template yang memakai skema ini.
     *
     * @param  Builder<SurveyClusterScheme>  $query
     */
    public function scopeWithQuestionProgress(Builder $query): void
    {
        $questions = fn (): Builder => SurveyQuestion::query()
            ->inLatestTemplateVersion()
            ->whereHas('section.formVersion.form', fn (Builder $form): Builder => $form
                ->whereColumn('survey_forms.survey_cluster_scheme_id', 'survey_cluster_schemes.id'))
            ->selectRaw('count(*)');
        $ownCluster = fn (Builder $cluster): Builder => $cluster
            ->whereColumn('survey_clusters.survey_cluster_scheme_id', 'survey_cluster_schemes.id');

        $query->addSelect([
            'clustered_questions_count' => $questions()->whereHas('cluster', $ownCluster),
            'unclustered_questions_count' => $questions()
                ->whereIn('survey_questions.type', SurveyCluster::SCORABLE_TYPES)
                ->whereDoesntHave('cluster', $ownCluster),
        ]);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(QuestionnaireLevel::class, 'questionnaire_level_id');
    }

    public function clusters(): HasMany
    {
        return $this->hasMany(SurveyCluster::class)->orderBy('sort_order')->orderBy('id');
    }

    public function forms(): HasMany
    {
        return $this->hasMany(SurveyForm::class);
    }

    /**
     * @param  Builder<SurveyClusterScheme>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<SurveyClusterScheme>  $query
     */
    public function scopeForAudience(Builder $query, string $audience): void
    {
        $query->where('audience', $audience);
    }

    /**
     * Teks panel laporan; nilai yang tidak diatur memakai teks umum dari nama skema.
     *
     * @return array{overline: string, title: string, subtitle: string, sheet: string, cluster_metric: string, cluster_formula: string}
     */
    public function reportMeta(): array
    {
        $report = is_array($this->settings['report'] ?? null) ? $this->settings['report'] : [];

        return [
            'overline' => (string) ($report['overline'] ?? 'KLUSTER '.mb_strtoupper($this->name)),
            'title' => (string) ($report['title'] ?? 'Nilai tiap kluster '.$this->name),
            'subtitle' => (string) ($report['subtitle'] ?? ($this->description ?: 'Butir skala: rata-rata ÷ bobot maksimum · butir Ya/Tidak: % jawaban sesuai harapan. Klik kluster untuk melihat rincian butir.')),
            'sheet' => (string) ($report['sheet'] ?? mb_strtoupper($this->name)),
            'cluster_metric' => (string) ($report['cluster_metric'] ?? 'Nilai kluster'),
            'cluster_formula' => (string) ($report['cluster_formula'] ?? 'skala: rata-rata butir ÷ '.$this->scale_max.' · Ya/Tidak: rata-rata simpulan'),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function answerWeights(): array
    {
        $weights = is_array($this->settings['answer_weights'] ?? null) && $this->settings['answer_weights'] !== [] ? $this->settings['answer_weights'] : self::DEFAULT_ANSWER_WEIGHTS;

        return collect($weights)
            ->mapWithKeys(fn ($weight, $label): array => [mb_strtolower(trim((string) $label)) => (int) $weight])
            ->all();
    }

    /**
     * Bobot dari jawaban berlabel ("Setuju" = 3) atau angka ("3" = 3) dalam rentang 1..scale_max.
     */
    public function answerWeight(string $answerLabel): ?int
    {
        $answer = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $answerLabel)));

        if (is_numeric($answer)) {
            $weight = (int) round((float) $answer);

            return $weight >= 1 && $weight <= $this->scale_max ? $weight : null;
        }

        return $this->answerWeights()[$answer] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function catalog(): array
    {
        return array_values(array_filter(
            is_array($this->settings['catalog'] ?? null) ? $this->settings['catalog'] : [],
            fn ($item): bool => is_array($item) && filled($item['label'] ?? null),
        ));
    }
}
