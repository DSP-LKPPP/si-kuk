<?php

declare(strict_types=1);

namespace App\Integrations\Monitoring\Services;

use App\Integrations\Monitoring\Models\ApiProvider;
use App\Integrations\Monitoring\Models\ApiRequestLog;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Psr\Http\Message\RequestInterface;

class ApiRequestLogger
{
    /**
     * Attach telemetry to an HTTP client. Guzzle invokes on_stats once per wire attempt,
     * including attempts made by Laravel's retry middleware.
     */
    public function instrument(PendingRequest $request, string $providerCode): PendingRequest
    {
        $providerCode = Str::lower(trim($providerCode));

        if ($providerCode === '' || Str::length($providerCode) > 30) {
            throw new InvalidArgumentException('Kode provider wajib diisi dan maksimal 30 karakter.');
        }

        $provider = ApiProvider::query()->firstOrCreate(
            ['code' => $providerCode],
            ['name' => Str::headline(str_replace(['-', '_'], ' ', $providerCode))],
        );

        return $request->withOptions([
            'on_stats' => function (TransferStats $stats) use ($provider): void {
                $this->record($provider, $stats);
            },
        ]);
    }

    private function record(ApiProvider $provider, TransferStats $stats): void
    {
        $request = $stats->getRequest();
        $response = $stats->getResponse();
        $statusCode = $response?->getStatusCode();
        $succeeded = $statusCode !== null && $statusCode >= 200 && $statusCode < 300;
        $durationMilliseconds = max(0, (int) round($stats->getTransferTime() * 1000));

        ApiRequestLog::query()->create([
            'provider_id' => $provider->id,
            'http_method' => $request->getMethod(),
            'endpoint' => $this->endpoint($request),
            'status_code' => $statusCode,
            'duration_ms' => $durationMilliseconds,
            'outcome' => $succeeded ? 'success' : 'failed',
            'error_type' => $succeeded ? null : ($statusCode === null ? 'connection_error' : 'http_error'),
            'requested_at' => now()->subMilliseconds($durationMilliseconds),
        ]);
    }

    private function endpoint(RequestInterface $request): string
    {
        // Query strings may contain credentials or personal filters, so only persist the path.
        $path = $request->getUri()->getPath();

        return Str::limit($path === '' ? '/' : $path, 255, '');
    }
}
