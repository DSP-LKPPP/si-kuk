<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;

/**
 * Skema kluster bawaan Level 1 (PUK, Pengawas, Peserta) sesuai workbook
 * "REKAP OLAH HASIL KUESIONER + OLAH SKM.xlsx". Hanya dipakai untuk mengisi data awal
 * skema kluster; setelah itu kluster dikelola di database lewat menu Skema Kluster.
 */
final class LevelOneClusterCatalog
{
    public const LEVEL_CODE = 'level_1';

    /**
     * @return list<array{code: string, name: string, audience: string, scale_max: int, numbering: string, description: string, clusters: array<string, string>, settings: array<string, mixed>}>
     */
    public static function schemes(): array
    {
        return [self::puk(), self::pengawas(), self::peserta()];
    }

    /**
     * @return array<string, mixed>
     */
    private static function puk(): array
    {
        return [
            'code' => 'level_1_pelaksana',
            'name' => 'Level 1 – Penyelenggara (PUK)',
            'audience' => 'pelaksana',
            'scale_max' => PukLevelOneClusters::SCALE_MAX,
            'numbering' => SurveyClusterScheme::NUMBERING_ITEM,
            'description' => 'Kluster Pengawas Ujian, Tata Kelola, dan Sistem sesuai rekap Excel PUK (rata-rata butir ÷ 5).',
            'clusters' => PukLevelOneClusters::clusters(),
            'settings' => [
                'report' => [
                    'overline' => 'KLUSTER PUK LEVEL 1',
                    'title' => 'Nilai tiap kluster PUK Level 1',
                    'subtitle' => 'Kluster Pengawas Ujian, Tata Kelola, dan Sistem sesuai rekap Excel PUK (rata-rata butir ÷ 5). Klik kluster untuk melihat rincian butir.',
                    'sheet' => 'PUK',
                    'cluster_metric' => 'Nilai kluster',
                    'cluster_formula' => 'rata-rata butir ÷ 5',
                ],
                'catalog' => array_map(fn (array $item): array => [
                    'code' => (string) $item['number'],
                    'order' => $item['number'],
                    'cluster' => $item['cluster'],
                    'label' => $item['label'],
                    'scoring' => SurveyCluster::SCORING_SCALE,
                ], PukLevelOneClusters::items()),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function pengawas(): array
    {
        return [
            'code' => 'level_1_pengawas',
            'name' => 'Level 1 – Pengawas',
            'audience' => 'pengawas',
            'scale_max' => 5,
            'numbering' => SurveyClusterScheme::NUMBERING_ITEM,
            'description' => 'Kluster Pelaksana Uji Kompetensi dan Level-1 sesuai rekap Excel PENGAWAS.',
            'clusters' => PengawasLevelOneClusters::clusters(),
            'settings' => [
                'report' => [
                    'overline' => 'KLUSTER PENGAWAS LEVEL 1',
                    'title' => 'Simpulan tiap kluster Pengawas Level 1',
                    'subtitle' => 'Kluster Pelaksana Uji Kompetensi dan Level-1 sesuai rekap Excel PENGAWAS. Simpulan butir = % jawaban sesuai harapan (Ya untuk butir 1–4, Tidak untuk butir temuan 5–11). Klik kluster untuk melihat rincian butir.',
                    'sheet' => 'PENGAWAS',
                    'cluster_metric' => 'Simpulan kluster',
                    'cluster_formula' => 'rata-rata simpulan butir',
                ],
                'catalog' => array_map(fn (array $item): array => [
                    'code' => (string) $item['number'],
                    'order' => $item['number'],
                    'cluster' => $item['cluster'],
                    'label' => $item['label'],
                    'scoring' => SurveyCluster::SCORING_YES_NO,
                    'expected' => $item['expected'],
                ], PengawasLevelOneClusters::items()),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function peserta(): array
    {
        $catalog = array_map(fn (array $item): array => array_filter([
            'code' => $item['code'],
            'order' => $item['number'],
            'cluster' => $item['cluster'],
            'label' => $item['label'],
            'aliases' => $item['aliases'] ?? [],
            'scoring' => $item['kind'] === PesertaLevelOneClusters::KIND_YES_NO ? SurveyCluster::SCORING_YES_NO : SurveyCluster::SCORING_SCALE,
            'expected' => $item['expected'] ?? null,
            'cluster_label' => $item['cluster_label'] ?? null,
        ], fn ($value): bool => $value !== null && $value !== []), PesertaLevelOneClusters::items());

        $catalog[] = [
            'order' => 900,
            'cluster' => PesertaLevelOneClusters::FACTOR_CLUSTER,
            'label' => PesertaLevelOneClusters::FACTOR_QUESTION,
            'scoring' => SurveyCluster::SCORING_INFO,
        ];

        return [
            'code' => 'level_1_peserta',
            'name' => 'Level 1 – Peserta',
            'audience' => 'peserta',
            'scale_max' => PesertaLevelOneClusters::SCALE_MAX,
            'numbering' => SurveyClusterScheme::NUMBERING_SECTION,
            'description' => 'Kluster sesuai rekap Excel PESERTA. Butir Ya/Tidak memakai simpulan % jawaban sesuai harapan; butir skala 1–4 memakai rata-rata ÷ 4.',
            'clusters' => PesertaLevelOneClusters::clusters(),
            'settings' => [
                'report' => [
                    'overline' => 'KLUSTER PESERTA LEVEL 1',
                    'title' => 'Nilai tiap kluster Peserta Level 1',
                    'subtitle' => 'Kluster sesuai rekap Excel PESERTA. Butir Ya/Tidak (Pendaftaran, Pelaksana, Pengawas, Sarana & Prasarana) memakai simpulan % jawaban sesuai harapan; butir skala 1–4 (Peserta Tidak Lulus dan Materi) memakai rata-rata ÷ 4. Klik kluster untuk melihat rincian butir.',
                    'sheet' => 'PESERTA',
                    'cluster_metric' => 'Nilai kluster',
                    'cluster_formula' => 'Ya/Tidak: rata-rata simpulan · skala: rata-rata butir ÷ 4',
                ],
                'answer_weights' => PesertaLevelOneClusters::AGREEMENT_WEIGHTS,
                'catalog' => $catalog,
            ],
        ];
    }
}
