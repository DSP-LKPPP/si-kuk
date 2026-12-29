<?php

declare(strict_types=1);

use App\Filament\Pages\Monitoring\MetabaseTestPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'integrations.metabase.base_url' => 'https://metabase.test/',
        'integrations.metabase.api_key' => 'mb_secret',
        'integrations.metabase.supervisor_card_id' => 12,
    ]);
    Http::preventStrayRequests();
});

function metabaseTestUser(string $role): User
{
    Role::findOrCreate($role, 'web');
    $user = User::query()->create([
        'name' => 'Metabase Tester',
        'email' => $role.'-metabase@example.test',
        'password' => 'password123',
        'account_status' => 'approved',
    ]);
    $user->assignRole($role);

    return $user;
}

/**
 * @param  list<list<mixed>>  $rows
 * @return array<string, mixed>
 */
function metabaseResult(array $rows): array
{
    return [
        'status' => 'completed',
        'data' => [
            'cols' => [['name' => 'id'], ['name' => 'name'], ['name' => 'password'], ['name' => 'gender']],
            'rows' => $rows,
        ],
    ];
}

test('one click sends exactly one request and shows the allowed columns', function () {
    Http::fake(['metabase.test/*' => Http::response(metabaseResult([[849544, 'Budi Contoh', 'hash-rahasia', 1]]), 202)]);

    Livewire::actingAs(metabaseTestUser('super_admin'))
        ->test(MetabaseTestPage::class)
        ->callAction('fetch_supervisor')
        ->assertSet('supervisor', ['id' => 849544, 'name' => 'Budi Contoh', 'gender' => 1])
        ->assertSee('Laki-laki')
        ->assertSee('Budi Contoh')
        ->assertSee('/api/card/12/query')
        ->assertDontSee('hash-rahasia')
        ->assertDontSee('mb_secret')
        ->callAction('fetch_supervisor');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://metabase.test/api/card/12/query'
        && $request->hasHeader('X-API-Key', 'mb_secret'));
    $this->assertDatabaseHas('api_request_logs', ['status_code' => 202, 'outcome' => 'success']);
});

test('failures are logged as failed and never retried', function (array $body, int $status, string $errorType) {
    Http::fake(['metabase.test/*' => Http::response($body, $status)]);

    Livewire::actingAs(metabaseTestUser('super_admin'))
        ->test(MetabaseTestPage::class)
        ->callAction('fetch_supervisor')
        ->assertSet('supervisor', null)
        ->assertNotified('Gagal mengambil data');

    Http::assertSentCount(1);
    $this->assertDatabaseCount('api_request_logs', 1);
    $this->assertDatabaseHas('api_request_logs', [
        'status_code' => $status,
        'outcome' => 'failed',
        'error_type' => $errorType,
    ]);
})->with([
    'invalid key' => [[], 401, 'http_error'],
    'server error' => [[], 500, 'http_error'],
    'query error inside a successful response' => [['status' => 'failed', 'error' => 'Unknown column'], 202, 'query_error'],
    'more than one row' => [metabaseResult([[1, 'A', 'x', 1], [2, 'B', 'y', 2]]), 202, 'too_many_rows'],
    'unknown response' => [['foo' => 'bar'], 200, 'invalid_response'],
]);

test('a connection failure is logged without retrying', function () {
    Http::fake(['metabase.test/*' => Http::failedConnection()]);

    Livewire::actingAs(metabaseTestUser('super_admin'))
        ->test(MetabaseTestPage::class)
        ->callAction('fetch_supervisor')
        ->assertNotified('Gagal mengambil data');

    Http::assertSentCount(1);
});

test('the bundled certificate chain is valid and used for verification', function () {
    $options = null;
    Http::fake(function (Request $request, array $requestOptions) use (&$options) {
        $options = $requestOptions;

        return Http::response(metabaseResult([]), 202);
    });

    Livewire::actingAs(metabaseTestUser('super_admin'))
        ->test(MetabaseTestPage::class)
        ->callAction('fetch_supervisor');

    $bundle = (string) file_get_contents($options['verify']);
    $intermediate = openssl_x509_parse($bundle);

    expect(substr_count($bundle, 'BEGIN CERTIFICATE'))->toBe(2)
        ->and($intermediate['subject']['CN'])->toBe('GlobalSign GCC R46 DV TLS CA 2025');
});

test('an empty result is reported as not found', function () {
    Http::fake(['metabase.test/*' => Http::response(metabaseResult([]), 202)]);

    Livewire::actingAs(metabaseTestUser('super_admin'))
        ->test(MetabaseTestPage::class)
        ->callAction('fetch_supervisor')
        ->assertNotified('Terhubung, tetapi data tidak ditemukan');
});

test('the button is disabled until metabase is configured', function () {
    config(['integrations.metabase.api_key' => null]);

    Livewire::actingAs(metabaseTestUser('super_admin'))
        ->test(MetabaseTestPage::class)
        ->assertActionDisabled('fetch_supervisor')
        ->assertSee('Konfigurasi belum lengkap');
});

test('only super admins can open the page', function () {
    $this->actingAs(metabaseTestUser('admin'))
        ->get(MetabaseTestPage::getUrl())
        ->assertForbidden();
});
