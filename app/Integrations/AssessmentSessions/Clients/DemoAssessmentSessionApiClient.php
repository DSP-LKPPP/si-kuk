<?php

declare(strict_types=1);

namespace App\Integrations\AssessmentSessions\Clients;

use App\Integrations\AssessmentSessions\Contracts\AssessmentSessionApiProvider;
use App\Integrations\Monitoring\Services\ApiRequestLogger;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

class DemoAssessmentSessionApiClient implements AssessmentSessionApiProvider
{
    public function __construct(private readonly ApiRequestLogger $requestLogger) {}

    /**
     * Fetch the local demo endpoint. Replace this adapter when the official API contract is available.
     *
     * @return list<array<string, mixed>>
     */
    public function fetchSessions(): array
    {
        return $this->sessions($this->request());
    }

    /**
     * @return array{status: int, sessions: int}
     */
    public function checkConnection(): array
    {
        $response = $this->request();

        return [
            'status' => $response->status(),
            'sessions' => count($this->sessions($response)),
        ];
    }

    private function request(): Response
    {
        if (app()->environment('production')) {
            throw new RuntimeException('API demo hanya dapat digunakan di local/testing.');
        }

        $configuration = config('integrations.assessment_sessions.demo');
        $baseUrl = (string) ($configuration['base_url'] ?? '');
        $token = (string) ($configuration['token'] ?? '');
        $endpoint = (string) ($configuration['endpoint'] ?? '');

        if ($baseUrl === '' || $token === '' || $endpoint === '') {
            throw new RuntimeException('Konfigurasi URL, token, dan endpoint API demo wajib diatur.');
        }

        $request = Http::acceptJson()
            ->withToken($token)
            ->connectTimeout((int) $configuration['connect_timeout'])
            ->timeout((int) $configuration['timeout'])
            ->retry([100, 300, 700], 0, static function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429));
            });

        return $this->requestLogger
            ->instrument($request, 'mock-http')
            ->get(rtrim($baseUrl, '/').'/'.ltrim($endpoint, '/'))
            ->throw();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sessions(Response $response): array
    {
        $sessions = $response->json('data');

        if (! is_array($sessions) || ! array_is_list($sessions)) {
            throw new UnexpectedValueException('Respons API demo tidak memiliki daftar data sesi yang valid.');
        }

        return $sessions;
    }
}
