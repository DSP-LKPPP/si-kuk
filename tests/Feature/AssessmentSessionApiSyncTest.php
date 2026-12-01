<?php

declare(strict_types=1);

use App\Integrations\AssessmentSessions\Clients\DemoAssessmentSessionApiClient;
use App\Integrations\AssessmentSessions\Models\ApiAssessmentSessionMapping;
use App\Integrations\AssessmentSessions\Providers\MockAssessmentSessionProvider;
use App\Integrations\AssessmentSessions\Services\AssessmentSessionSyncService;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\AssessmentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('local get api requires bearer auth and returns demo sessions', function () {
    config(['integrations.assessment_sessions.demo.token' => 'local-test-token']);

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
        'integrations.assessment_sessions.demo.token' => 'local-test-token',
        'integrations.assessment_sessions.demo.base_url' => 'http://kuk.test',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'kuk.test/api/demo/assessment-sessions' => Http::response([
            'data' => $payload,
            'meta' => ['count' => count($payload), 'simulated' => true],
        ]),
    ]);

    expect(app(DemoAssessmentSessionApiClient::class)->checkConnection())
        ->toBe(['status' => 200, 'sessions' => 1]);

    $service = app(AssessmentSessionSyncService::class);
    expect($service->syncMock())->toBe(['sessions' => 1, 'actors' => 3]);
    expect($service->syncMock())->toBe(['sessions' => 1, 'actors' => 3]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://kuk.test/api/demo/assessment-sessions'
        && $request->hasHeader('Authorization', 'Bearer local-test-token'));

    $this->assertDatabaseCount('assessment_sessions', 1);
    $this->assertDatabaseCount('users', 3);
    $this->assertDatabaseCount('assessment_session_members', 3);
    $this->assertDatabaseHas('api_assessment_session_mappings', [
        'external_id' => 'SESI-DEMO-001',
        'external_status' => 'APPROVED',
    ]);
    $this->assertDatabaseHas('api_providers', ['code' => 'mock-http']);
    $this->assertDatabaseHas('api_sync_logs', ['status' => 'success']);
    $this->assertDatabaseHas('assessment_session_members', [
        'identity_number' => '3174010101900002',
        'role' => 'pelaksana',
        'attendance_status' => 'BERTUGAS',
    ]);
    $this->assertDatabaseCount('api_sync_logs', 2);
    expect(Schema::hasColumn('assessment_sessions', 'external_code'))->toBeFalse();
    expect(Schema::hasColumn('assessment_sessions', 'external_status'))->toBeFalse();
    expect(Schema::hasColumn('assessment_sessions', 'source'))->toBeFalse();
    expect(ApiAssessmentSessionMapping::query()->firstOrFail()->provider->code)->toBe('mock-http');
});

test('invalid api payload is recorded as a failed sync without changing assessment data', function () {
    $service = app(AssessmentSessionSyncService::class);

    expect(fn () => $service->sync(null, 'mock-http', [['kode_sesi' => 'INVALID']]))
        ->toThrow(ValidationException::class);

    $this->assertDatabaseHas('api_sync_logs', [
        'status' => 'failed',
        'provider_id' => DB::table('api_providers')->where('code', 'mock-http')->value('id'),
    ]);
    $this->assertDatabaseCount('assessment_sessions', 0);
    $this->assertDatabaseCount('api_assessment_session_mappings', 0);
});

test('sync adopts a legacy external session mapping without duplicating its session', function () {
    $session = AssessmentSession::query()->create([
        'name' => 'Legacy assessment session',
        'status' => 'draft',
    ]);
    $legacyProvider = ApiProvider::query()->firstOrCreate(
        ['code' => 'legacy-import'],
        ['name' => 'Legacy API imports'],
    );
    ApiAssessmentSessionMapping::query()->create([
        'provider_id' => $legacyProvider->id,
        'assessment_session_id' => $session->id,
        'external_id' => 'SESI-DEMO-001',
        'external_status' => 'PENDING',
    ]);

    $result = app(AssessmentSessionSyncService::class)->sync(
        null,
        'mock-http',
        app(MockAssessmentSessionProvider::class)->sessions(),
    );

    expect($result)->toBe(['sessions' => 1, 'actors' => 3]);
    $this->assertDatabaseCount('assessment_sessions', 1);
    $this->assertDatabaseHas('api_assessment_session_mappings', [
        'provider_id' => DB::table('api_providers')->where('code', 'mock-http')->value('id'),
        'assessment_session_id' => $session->id,
        'external_id' => 'SESI-DEMO-001',
        'external_status' => 'APPROVED',
    ]);
    $this->assertDatabaseCount('api_assessment_session_mappings', 1);
});
