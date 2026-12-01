<?php

declare(strict_types=1);

namespace App\Integrations\Monitoring\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ApplicationHealthMetrics
{
    /**
     * @return array{
     *     environment: string,
     *     php_version: string,
     *     laravel_version: string,
     *     memory_used_mb: float,
     *     memory_peak_mb: float,
     *     database: array{status: string, duration_ms: int},
     *     checked_at: string
     * }
     */
    public function snapshot(): array
    {
        return [
            'environment' => app()->environment(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'memory_used_mb' => round(memory_get_usage(true) / 1024 / 1024, 1),
            'memory_peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 1),
            'database' => $this->database(),
            'checked_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @return array{status: string, duration_ms: int}
     */
    private function database(): array
    {
        $startedAt = hrtime(true);

        try {
            DB::selectOne('SELECT 1');
        } catch (QueryException $exception) {
            report($exception);

            return [
                'status' => 'unavailable',
                'duration_ms' => max(0, (int) round((hrtime(true) - $startedAt) / 1_000_000)),
            ];
        }

        return [
            'status' => 'healthy',
            'duration_ms' => max(0, (int) round((hrtime(true) - $startedAt) / 1_000_000)),
        ];
    }
}
