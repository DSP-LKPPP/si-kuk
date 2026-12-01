<?php

declare(strict_types=1);

namespace App\Filament\Resources\ApiRequestLogs\Widgets;

use App\Integrations\Monitoring\Services\ApiRequestMetrics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ApiRequestStatsOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Ringkasan hari ini';

    protected function getStats(): array
    {
        $metrics = resolve(ApiRequestMetrics::class)->today();

        return [
            Stat::make('Total permintaan', number_format($metrics['total']))
                ->description('Permintaan API hari ini')
                ->icon('heroicon-o-paper-airplane'),
            Stat::make('Berhasil', number_format($metrics['successful']))
                ->description('Respons sukses')
                ->color('success')
                ->icon('heroicon-o-check-circle'),
            Stat::make('Gagal', number_format($metrics['failed']))
                ->description('Termasuk kegagalan koneksi dan respons HTTP error')
                ->color($metrics['failed'] > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-exclamation-circle'),
            Stat::make('Rata-rata durasi', number_format($metrics['average_duration_ms']).' ms')
                ->description('Waktu respons rata-rata')
                ->icon('heroicon-o-clock'),
        ];
    }
}
