<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;

/**
 * Skema kluster bawaan Non Level 1 (Peserta, Asesor, Pengawas, PUK, Tim Layanan) sesuai olahan
 * "Olah Non Level 1_Kuesioner Uji Sertifikasi Pengadaan Barang_Jasa Pemerintah (Jawaban).xlsx".
 *
 * Kluster = aspek penilaian. Nilai aspek = rata-rata skor (1–4) ÷ 4, disajikan pada skala 0–100.
 * Pilihan saran perbaikan tidak dinilai dan ditampilkan sebagai frekuensi tiap pilihan.
 * Self Declare Asesor = rata-rata % jawaban sesuai harapan.
 */
final class NonLevelOneClusterCatalog
{
    public const LEVEL_CODE = 'non_level_1';

    public const LEVEL_NAME = 'Non Level 1 (PPK, Pokja Pemilihan, Kepala UKPBJ, Perpindahan & Kenaikan Jenjang JFPPBJ)';

    public const SCALE_MAX = 4;

    /** @var array<string, string> */
    private const AUDIENCE_TITLES = [
        RespondentType::PESERTA => 'Peserta',
        RespondentType::ASESOR => 'Asesor',
        RespondentType::PENGAWAS => 'Pengawas',
        RespondentType::PELAKSANA => 'PUK',
        RespondentType::TIM_LAYANAN => 'Tim Layanan',
    ];

    /**
     * @return list<array{code: string, name: string, audience: string, scale_max: int, numbering: string, description: string, clusters: array<string, string>, settings: array<string, mixed>}>
     */
    public static function schemes(): array
    {
        $schemes = [];
        foreach (array_keys(NonLevelOneForms::definitions()) as $audience) {
            $schemes[] = self::scheme($audience);
        }

        return $schemes;
    }

    /**
     * @return array{code: string, name: string, audience: string, scale_max: int, numbering: string, description: string, clusters: array<string, string>, settings: array<string, mixed>}
     */
    private static function scheme(string $audience): array
    {
        $title = self::AUDIENCE_TITLES[$audience];
        $aspects = NonLevelOneForms::aspectsFor($audience);
        $hasDeclaration = in_array('self_declare', $aspects, true);
        $formula = $hasDeclaration
            ? 'aspek: rata-rata skor ÷ 4 · Self Declare: rata-rata % jawaban sesuai harapan'
            : 'rata-rata skor ÷ 4';

        return [
            'code' => 'non_level_1_'.$audience,
            'name' => "Non Level 1 – {$title}",
            'audience' => $audience,
            'scale_max' => self::SCALE_MAX,
            'numbering' => SurveyClusterScheme::NUMBERING_ITEM,
            'description' => "Aspek penilaian {$title} Non Level 1 sesuai olahan Excel ({$formula}). Pilihan saran perbaikan ditampilkan sebagai frekuensi.",
            'clusters' => collect($aspects)->mapWithKeys(fn (string $aspect): array => [$aspect => NonLevelOneForms::ASPECTS[$aspect]['name']])->all(),
            'settings' => [
                'report' => [
                    'overline' => 'ASPEK '.mb_strtoupper($title).' NON LEVEL 1',
                    'title' => "Nilai tiap aspek {$title} Non Level 1",
                    'subtitle' => "Nilai aspek = rata-rata skor 1–4 ÷ 4 (skala 0–100), sesuai olahan Excel {$title}."
                        .($hasDeclaration ? ' Self Declare memakai % jawaban sesuai harapan.' : '')
                        .' Klik aspek untuk melihat sebaran skor dan frekuensi saran perbaikan.',
                    'sheet' => $title,
                    'cluster_metric' => 'Nilai aspek',
                    'cluster_formula' => $formula,
                ],
                'catalog' => self::catalog($audience),
            ],
        ];
    }

    /**
     * Butir rujukan untuk saran kluster otomatis pada template yang dibuat manual.
     *
     * @return list<array<string, mixed>>
     */
    private static function catalog(string $audience): array
    {
        $catalog = [];
        $seen = [];
        $order = 0;
        foreach (NonLevelOneForms::definitions()[$audience]['sections'] as $section) {
            foreach ($section['questions'] as $question) {
                $key = $question['cluster'].'|'.$question['item'];
                if ($question['cluster'] === null || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $order++;

                $catalog[] = array_filter([
                    'code' => $question['item'],
                    'order' => $order,
                    'cluster' => $question['cluster'],
                    'label' => $question['label'],
                    'scoring' => $question['scoring'] ?? SurveyCluster::SCORING_SCALE,
                    'expected' => $question['expected'],
                ], fn ($value): bool => $value !== null);
            }
        }

        return $catalog;
    }
}
