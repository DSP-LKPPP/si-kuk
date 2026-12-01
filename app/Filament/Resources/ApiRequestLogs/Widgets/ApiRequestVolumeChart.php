<?php

declare(strict_types=1);

namespace App\Filament\Resources\ApiRequestLogs\Widgets;

use App\Integrations\Monitoring\Services\ApiRequestMetrics;
use Filament\Widgets\ChartWidget;

class ApiRequestVolumeChart extends ChartWidget
{
    protected ?string $heading = 'Permintaan API per hari';

    protected ?string $description = 'Volume 30 hari terakhir. Sumbu dimulai dari nol; setiap retry dihitung sebagai percobaan.';

    protected function getData(): array
    {
        $volume = resolve(ApiRequestMetrics::class)->dailyVolume();

        return [
            'datasets' => [
                [
                    'label' => 'Total',
                    'data' => $volume['totals'],
                    'borderColor' => '#6366f1',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.12)',
                    'fill' => true,
                    'tension' => 0.25,
                ],
                [
                    'label' => 'Berhasil',
                    'data' => $volume['successful'],
                    'borderColor' => '#16a34a',
                    'backgroundColor' => 'rgba(22, 163, 74, 0.08)',
                    'tension' => 0.25,
                ],
                [
                    'label' => 'Gagal',
                    'data' => $volume['failed'],
                    'borderColor' => '#dc2626',
                    'backgroundColor' => 'rgba(220, 38, 38, 0.08)',
                    'tension' => 0.25,
                ],
            ],
            'labels' => $volume['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'align' => 'start',
                ],
                'tooltip' => [
                    'mode' => 'index',
                    'intersect' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'autoSkip' => true,
                        'maxTicksLimit' => 10,
                        'maxRotation' => 0,
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'min' => 0,
                    'title' => [
                        'display' => true,
                        'text' => 'Jumlah percobaan',
                    ],
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
            'elements' => [
                'line' => [
                    'borderWidth' => 2,
                ],
                'point' => [
                    'radius' => 2,
                    'hoverRadius' => 5,
                ],
            ],
        ];
    }
}
