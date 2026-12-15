<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\YesNoAnswer;
use Database\Factories\SurveyClusterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kluster penilaian dalam satu skema kluster. Pertanyaan template terhubung lewat
 * survey_questions.survey_cluster_id; rincian butir disimpan di config pertanyaan
 * (kunci CONFIG_*), sehingga ikut tersalin dan tercatat pada setiap versi template.
 */
class SurveyCluster extends Model
{
    /** @use HasFactory<SurveyClusterFactory> */
    use HasFactory;

    /** Nomor/kode butir yang tampil di laporan, mis. "A5" atau "12". */
    public const CONFIG_ITEM = 'cluster_item';

    /** Urutan butir dalam kluster (angka). */
    public const CONFIG_ORDER = 'cluster_order';

    /** Cara hitung butir: SCORING_*. */
    public const CONFIG_SCORING = 'cluster_scoring';

    /** Jawaban yang diharapkan untuk butir Ya/Tidak: YesNoAnswer::YES / YesNoAnswer::NO. */
    public const CONFIG_EXPECTED = 'cluster_expected';

    /** Teks kolom "Kluster" pada rincian bila berbeda dari nama kluster. */
    public const CONFIG_LABEL = 'cluster_label';

    public const CONFIG_KEYS = [self::CONFIG_ITEM, self::CONFIG_ORDER, self::CONFIG_SCORING, self::CONFIG_EXPECTED, self::CONFIG_LABEL];

    public const SCORING_SCALE = 'scale';

    public const SCORING_YES_NO = 'yes_no';

    /** Ditampilkan di rincian (sebaran jawaban) tanpa ikut dinilai. */
    public const SCORING_INFO = 'info';

    public const SCORING_LABELS = [
        self::SCORING_SCALE => 'Skala (rata-rata ÷ bobot maks.)',
        self::SCORING_YES_NO => 'Ya/Tidak (% sesuai harapan)',
        self::SCORING_INFO => 'Informasi (tidak dinilai)',
    ];

    public const EXPECTED_LABELS = [
        YesNoAnswer::YES => 'Ya',
        YesNoAnswer::NO => 'Tidak',
    ];

    protected $fillable = [
        'survey_cluster_scheme_id', 'code', 'name', 'description', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(SurveyClusterScheme::class, 'survey_cluster_scheme_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class);
    }

    /**
     * Cara hitung bawaan menurut tipe pertanyaan bila belum diatur.
     */
    public static function defaultScoringFor(string $questionType): string
    {
        return in_array($questionType, ['radio', 'checkbox', 'select'], true)
            ? self::SCORING_YES_NO
            : self::SCORING_SCALE;
    }
}
