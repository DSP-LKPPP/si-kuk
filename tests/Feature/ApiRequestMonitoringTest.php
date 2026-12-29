<?php

declare(strict_types=1);

use App\Integrations\AssessmentSessions\Clients\DemoAssessmentSessionApiClient;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Integrations\Monitoring\Models\ApiRequestLog;
use App\Integrations\Monitoring\Services\ApiRequestLogger;
use App\Integrations\Monitoring\Services\ApiRequestMetrics;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\TransferStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('outbound retry attempts are logged separately without query parameters', function () {
    config([
        'integrations.assessment_sessions.demo.base_url' => 'https://provider.test',
        'integrations.assessment_sessions.demo.endpoint' => '/api/demo/assessment-sessions?api_key=must-not-be-saved',
        'integrations.assessment_sessions.demo.token' => 'local-test-token',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'provider.test/api/demo/assessment-sessions?api_key=must-not-be-saved' => Http::sequence()
            ->push(['message' => 'temporary failure'], 503)
            ->push(['data' => []], 200),
    ]);

    $sessions = app(DemoAssessmentSessionApiClient::class)->fetchSessions();

    expect($sessions)->toBe([]);
    $this->assertDatabaseCount('api_request_logs', 2);
    $this->assertDatabaseHas('api_request_logs', [
        'http_method' => 'GET',
        'endpoint' => '/api/demo/assessment-sessions',
        'status_code' => 503,
        'outcome' => 'failed',
        'error_type' => 'http_error',
    ]);
    $this->assertDatabaseHas('api_request_logs', [
        'endpoint' => '/api/demo/assessment-sessions',
        'status_code' => 200,
        'outcome' => 'success',
        'error_type' => null,
    ]);
    $this->assertDatabaseMissing('api_request_logs', [
        'endpoint' => '/api/demo/assessment-sessions?api_key=must-not-be-saved',
    ]);
});

test('a connection failure is logged with its curl error code', function () {
    $request = app(ApiRequestLogger::class)->instrument(Http::baseUrl('https://provider.test'), 'test-api');

    $request->getOptions()['on_stats'](new TransferStats(new Request('POST', 'https://provider.test/api/items'), null, 0.05, 60));

    $this->assertDatabaseHas('api_request_logs', [
        'endpoint' => '/api/items',
        'status_code' => null,
        'outcome' => 'failed',
        'error_type' => 'connection_error:60',
    ]);
});

test('daily metrics include today totals and thirty calendar-day volume', function () {
    $this->travelTo('2026-12-01 12:00:00');
    $provider = ApiProvider::query()->create([
        'code' => 'test-api',
        'name' => 'Test API',
    ]);

    ApiRequestLog::query()->create([
        'provider_id' => $provider->id,
        'http_method' => 'GET',
        'endpoint' => '/api/items',
        'status_code' => 200,
        'duration_ms' => 100,
        'outcome' => 'success',
        'requested_at' => now()->subMinutes(5),
    ]);
    ApiRequestLog::query()->create([
        'provider_id' => $provider->id,
        'http_method' => 'GET',
        'endpoint' => '/api/items',
        'status_code' => 500,
        'duration_ms' => 300,
        'outcome' => 'failed',
        'error_type' => 'http_error',
        'requested_at' => now()->subMinutes(2),
    ]);
    ApiRequestLog::query()->create([
        'provider_id' => $provider->id,
        'http_method' => 'GET',
        'endpoint' => '/api/items',
        'status_code' => 200,
        'duration_ms' => 200,
        'outcome' => 'success',
        'requested_at' => now()->subDay(),
    ]);

    $metrics = app(ApiRequestMetrics::class);

    expect($metrics->today())->toBe([
        'total' => 2,
        'successful' => 1,
        'failed' => 1,
        'average_duration_ms' => 200,
    ]);
    $volume = $metrics->dailyVolume();
    expect($volume['labels'])->toHaveCount(30)
        ->and($volume['labels'][29])->toBe('01/12')
        ->and($volume['totals'][29])->toBe(2)
        ->and($volume['successful'][29])->toBe(1)
        ->and($volume['failed'][29])->toBe(1)
        ->and($volume['totals'][28])->toBe(1);

    $this->travelBack();
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
