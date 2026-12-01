<?php

declare(strict_types=1);

namespace App\Integrations\Monitoring\Services;

use App\Integrations\Monitoring\Models\ApiRequestLog;

class ApiRequestMetrics
{
    /**
     * @return array{total: int, successful: int, failed: int, average_duration_ms: int}
     */
    public function today(): array
    {
        $startOfDay = now()->startOfDay();
        $endOfDay = $startOfDay->copy()->endOfDay();
        $metrics = ApiRequestLog::query()
            ->whereBetween('requested_at', [$startOfDay, $endOfDay])
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN outcome = 'success' THEN 1 ELSE 0 END) AS successful")
            ->selectRaw("SUM(CASE WHEN outcome = 'failed' THEN 1 ELSE 0 END) AS failed")
            ->selectRaw('AVG(duration_ms) AS average_duration_ms')
            ->first();

        return [
            'total' => (int) ($metrics->total ?? 0),
            'successful' => (int) ($metrics->successful ?? 0),
            'failed' => (int) ($metrics->failed ?? 0),
            'average_duration_ms' => (int) round((float) ($metrics->average_duration_ms ?? 0)),
        ];
    }

    /**
     * @return array{labels: list<string>, totals: list<int>, successful: list<int>, failed: list<int>}
     */
    public function dailyVolume(): array
    {
        $today = now()->startOfDay();
        $firstDay = $today->copy()->subDays(29);
        $counts = ApiRequestLog::query()
            ->whereBetween('requested_at', [$firstDay, $today->copy()->endOfDay()])
            ->selectRaw('DATE(requested_at) AS day')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN outcome = 'success' THEN 1 ELSE 0 END) AS successful")
            ->selectRaw("SUM(CASE WHEN outcome = 'failed' THEN 1 ELSE 0 END) AS failed")
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $labels = [];
        $totals = [];
        $successful = [];
        $failed = [];

        for ($offset = 0; $offset < 30; $offset++) {
            $day = $firstDay->copy()->addDays($offset);
            $dayCount = $counts->get($day->toDateString());
            $labels[] = $day->format('d/m');
            $totals[] = (int) ($dayCount->total ?? 0);
            $successful[] = (int) ($dayCount->successful ?? 0);
            $failed[] = (int) ($dayCount->failed ?? 0);
        }

        return [
            'labels' => $labels,
            'totals' => $totals,
            'successful' => $successful,
            'failed' => $failed,
        ];
    }
}
