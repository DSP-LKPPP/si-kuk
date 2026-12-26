<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Role::findOrCreate('peserta', 'web');
    $this->participant = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
    ]);
    $this->participant->forceFill(['terms_accepted_at' => now(), 'email_verified_at' => now()])->save();
    $this->participant->assignRole('peserta');
    $this->profileUrl = route('home', ['tab' => 'profil']);
    $this->validProfile = [
        'name' => 'Budi Santoso, S.T.',
        'email' => 'budi@example.com',
        'identity_number' => '199001012020121001',
        'birth_date' => '1990-01-01',
        'institution' => 'Pemerintah Kota Makassar',
        'phone' => '0812-3456-7890',
    ];
});

it('updates every editable profile field without asking for the password', function (): void {
    $this->actingAs($this->participant)
        ->put(route('portal.profile.update'), [...$this->validProfile, 'account_status' => 'suspended'])
        ->assertSessionHasNoErrors()
        ->assertRedirect($this->profileUrl);

    $participant = $this->participant->refresh();
    expect($participant->only(['name', 'identity_number', 'institution', 'phone', 'account_status']))->toBe([
        'name' => 'Budi Santoso, S.T.',
        'identity_number' => '199001012020121001',
        'institution' => 'Pemerintah Kota Makassar',
        'phone' => '0812-3456-7890',
        'account_status' => 'approved',
    ])
        ->and($participant->birth_date->toDateString())->toBe('1990-01-01')
        ->and($participant->email_verified_at)->not->toBeNull();

    $this->get($this->profileUrl)->assertOk()->assertSee('value="Pemerintah Kota Makassar"', false);
});

it('requires the current password before changing the email', function (?string $currentPassword, bool $isChanged): void {
    $response = $this->actingAs($this->participant)
        ->from($this->profileUrl)
        ->put(route('portal.profile.update'), [...$this->validProfile, 'email' => 'budi.baru@example.com', 'current_password' => $currentPassword])
        ->assertRedirect($this->profileUrl);

    $isChanged ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrorsIn('profile', ['current_password']);

    $participant = $this->participant->refresh();
    expect($participant->email)->toBe($isChanged ? 'budi.baru@example.com' : 'budi@example.com')
        ->and($participant->email_verified_at === null)->toBe($isChanged);
})->with([
    'missing' => [null, false],
    'wrong' => ['salah', false],
    'correct' => ['Password123!', true],
]);

it('rejects invalid profile data', function (string $field, string $value): void {
    User::create(['name' => 'Orang Lain', 'email' => 'lain@example.com', 'password' => 'Password123!']);

    $this->actingAs($this->participant)
        ->put(route('portal.profile.update'), [...$this->validProfile, 'current_password' => 'Password123!', $field => $value])
        ->assertSessionHasErrorsIn('profile', [$field]);

    expect($this->participant->refresh()->name)->toBe('Budi Santoso');
})->with([
    'empty name' => ['name', ''],
    'taken email' => ['email', 'lain@example.com'],
    'identity longer than the column' => ['identity_number', str_repeat('1', 51)],
    'future birth date' => ['birth_date', '2999-01-01'],
    'phone with letters' => ['phone', 'nomor saya'],
]);

it('changes the password and signs out other devices', function (): void {
    config(['session.driver' => 'database']);
    $otherUser = User::create(['name' => 'Orang Lain', 'email' => 'lain@example.com', 'password' => 'Password123!']);
    foreach (['perangkat-lain' => $this->participant->id, 'milik-orang-lain' => $otherUser->id] as $sessionId => $userId) {
        DB::table('sessions')->insert(['id' => $sessionId, 'user_id' => $userId, 'payload' => '', 'last_activity' => now()->timestamp]);
    }

    $this->actingAs($this->participant)
        ->put(route('portal.profile.password'), ['current_password' => 'Password123!', 'password' => 'SandiBaru456!', 'password_confirmation' => 'SandiBaru456!'])
        ->assertSessionHasNoErrors()
        ->assertRedirect($this->profileUrl);

    expect(Hash::check('SandiBaru456!', $this->participant->refresh()->password))->toBeTrue();
    $this->assertAuthenticatedAs($this->participant);
    $this->assertDatabaseMissing('sessions', ['id' => 'perangkat-lain']);
    $this->assertDatabaseHas('sessions', ['id' => 'milik-orang-lain']);
});

it('keeps the password when the change request is invalid', function (array $input, string $field): void {
    $this->actingAs($this->participant)
        ->put(route('portal.profile.password'), $input)
        ->assertSessionHasErrorsIn('password', [$field]);

    expect(Hash::check('Password123!', $this->participant->refresh()->password))->toBeTrue();
})->with([
    'wrong current password' => [['current_password' => 'salah', 'password' => 'SandiBaru456!', 'password_confirmation' => 'SandiBaru456!'], 'current_password'],
    'different confirmation' => [['current_password' => 'Password123!', 'password' => 'SandiBaru456!', 'password_confirmation' => 'lain'], 'password'],
    'too short' => [['current_password' => 'Password123!', 'password' => 'a1', 'password_confirmation' => 'a1'], 'password'],
]);

it('requires signing in to change a profile or password', function (string $route): void {
    $this->putJson(route($route))->assertUnauthorized();
})->with(['portal.profile.update', 'portal.profile.password']);

it('derives the questionnaire age group from the birth date', function (string $birthDate, ?string $ageGroup): void {
    $this->travelTo('2026-06-10');

    expect((new User(['birth_date' => $birthDate]))->ageGroup())->toBe($ageGroup);
})->with([
    ['2006-06-11', '< 20 Tahun'],
    ['2006-06-10', null],
    ['2005-06-10', '21 - 30 Tahun'],
    ['1995-06-11', '21 - 30 Tahun'],
    ['1995-06-10', '31 - 40 Tahun'],
    ['1975-06-10', '> 50 Tahun'],
]);
