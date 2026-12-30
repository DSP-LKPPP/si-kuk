<?php

declare(strict_types=1);

use App\Models\ParticipantProfile;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function syncedAccount(string $role = 'peserta'): User
{
    $user = UserFactory::new()->create(['email' => 'budi@example.test', 'account_status' => 'approved']);
    $user->forceFill(['uses_temporary_password' => true, 'terms_accepted_at' => now()])->save();
    $user->assignRole(Role::findOrCreate($role, 'web'));
    ParticipantProfile::query()->create([
        'user_id' => $user->id, 'nik' => '3300000000000001', 'nip' => '198705172010011001', 'nrp' => '87050001', 'exam_number' => '012600001',
    ]);

    return $user;
}

function signIn(string $password): TestResponse
{
    return test()->post(route('portal.login.store'), ['email' => 'budi@example.test', 'password' => $password]);
}

test('an account without its own password can sign in with an identity or exam number', function (string $number): void {
    $user = syncedAccount();

    signIn($number)->assertRedirect(route('portal.password.setup'));

    $this->assertAuthenticatedAs($user);
})->with([
    'NIK' => '3300000000000001',
    'NIP dengan spasi' => '19870517 201001 1 001',
    'NRP' => '87050001',
    'nomor ujian' => '012600001',
]);

test('the password suggestion can be skipped and keeps the original destination', function (): void {
    syncedAccount();
    $this->withSession(['url.intended' => url('/program/contoh/kuesioner')]);
    signIn('012600001');

    $this->get(route('portal.password.setup'))
        ->assertOk()
        ->assertSee(url('/program/contoh/kuesioner'))
        ->assertSee('Lewati untuk sekarang');
});

test('creating a password ends the use of identity numbers', function (): void {
    $user = syncedAccount();
    signIn('012600001');

    $this->post(route('portal.password.setup.store'), ['password' => '3300000000000001', 'password_confirmation' => '3300000000000001'])
        ->assertSessionHasErrors('password');
    $this->post(route('portal.password.setup.store'), ['password' => 'Rahasia-Baru-9', 'password_confirmation' => 'Rahasia-Baru-9'])
        ->assertRedirect(route('home'));
    expect(Hash::check('Rahasia-Baru-9', $user->refresh()->password))->toBeTrue()
        ->and($user->uses_temporary_password)->toBeFalse();

    $this->post(route('portal.password.setup.store'), ['password' => 'Rahasia-Lain-9', 'password_confirmation' => 'Rahasia-Lain-9'])->assertForbidden();
    $this->post(route('portal.logout'));
    signIn('012600001')->assertSessionHasErrors('email');
    $this->assertGuest();
    signIn('Rahasia-Baru-9')->assertRedirect(route('home'));
});

test('identity numbers are refused for own-password accounts, admins, and when the feature is off', function (Closure $arrange): void {
    $arrange();

    signIn('3300000000000001')->assertSessionHasErrors('email');

    $this->assertGuest();
})->with([
    'akun dengan password sendiri' => fn () => syncedAccount()->forceFill(['uses_temporary_password' => false])->save(),
    'akun admin' => fn () => syncedAccount('super_admin'),
    'fitur dimatikan' => function (): void {
        syncedAccount();
        config(['auth.temporary_password' => false]);
    },
]);

test('short placeholder numbers never work as a password', function (): void {
    syncedAccount()->participantProfile->update(['nik' => '0', 'nip' => '-']);

    signIn('0')->assertSessionHasErrors('email');
    signIn('-')->assertSessionHasErrors('email');
});

test('sign in is locked after five wrong passwords', function (): void {
    syncedAccount();
    foreach (range(1, 5) as $attempt) {
        signIn('salah-'.$attempt)->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);
    }

    signIn('012600001')->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan. Coba lagi dalam 5 menit.']);
    $this->travel(6)->minutes();
    signIn('012600001')->assertRedirect(route('portal.password.setup'));
});

test('repeated guessing in a day only leaves the real password usable', function (): void {
    syncedAccount()->forceFill(['password' => 'Rahasia-Asli-9', 'uses_temporary_password' => true])->saveQuietly();
    foreach (range(1, 20) as $attempt) {
        signIn('salah-'.$attempt);
        $this->travel(6)->minutes();
    }

    signIn('012600001')->assertSessionHasErrors('email');
    signIn('Rahasia-Asli-9')->assertRedirect(route('home'));
});

test('the login page explains the temporary password', function (): void {
    syncedAccount();
    $this->withSession(['auth_email' => 'budi@example.test']);

    $this->get(route('portal.login'))->assertOk()->assertSee('Masuk dengan NIK, NIP, NRP, atau nomor ujian')->assertDontSee('012600001');
});
