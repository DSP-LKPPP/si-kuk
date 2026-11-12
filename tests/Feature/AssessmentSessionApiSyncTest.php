<?php

declare(strict_types=1);

use App\Services\AssessmentSessionSyncService;
use App\Services\MockAssessmentSessionProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('local get api requires bearer auth and returns demo sessions', function () {
    config(['services.lkpp_exam.mock_token' => 'local-test-token']);

    $this->getJson('/api/demo/assessment-sessions')->assertUnauthorized();
    $this->withToken('wrong')->getJson('/api/demo/assessment-sessions')->assertUnauthorized();
    $this->withToken('local-test-token')
        ->getJson('/api/demo/assessment-sessions')
        ->assertOk()
        ->assertJsonPath('meta.simulated', true)
        ->assertJsonPath('data.0.kode_sesi', 'SESI-DEMO-001');
});

test('mock api sync is repeatable and stores session and actor mappings', function () {
    $payload = app(MockAssessmentSessionProvider::class)->sessions();
    config([
        'services.lkpp_exam.mock_token' => 'local-test-token',
        'services.lkpp_exam.base_url' => 'http://kuk.test',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'kuk.test/api/demo/assessment-sessions' => Http::response([
            'data' => $payload,
            'meta' => ['count' => count($payload), 'simulated' => true],
        ]),
    ]);

    $service = app(AssessmentSessionSyncService::class);
    expect($service->syncMock())->toBe(['sessions' => 1, 'actors' => 3]);
    expect($service->syncMock())->toBe(['sessions' => 1, 'actors' => 3]);

    $this->assertDatabaseCount('assessment_sessions', 1);
    $this->assertDatabaseCount('users', 3);
    $this->assertDatabaseCount('assessment_session_members', 3);
    $this->assertDatabaseHas('assessment_sessions', [
        'external_code' => 'SESI-DEMO-001',
        'source' => 'api',
        'external_status' => 'APPROVED',
    ]);
    $this->assertDatabaseHas('assessment_session_members', [
        'identity_number' => '3174010101900002',
        'role' => 'pelaksana',
        'attendance_status' => 'BERTUGAS',
    ]);
    $this->assertDatabaseCount('api_sync_logs', 2);
});
