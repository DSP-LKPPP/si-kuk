<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('renders the login form with placeholders and a password visibility toggle', function (): void {
    User::create(['name' => 'Peserta Uji', 'email' => 'peserta@example.com', 'password' => 'Password123!']);

    $this->withSession(['auth_email' => 'peserta@example.com'])
        ->get(route('portal.login'))
        ->assertOk()
        ->assertSee('placeholder="nama@instansi.go.id"', false)
        ->assertSee('placeholder="Masukkan password Anda"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('data-password-toggle', false)
        ->assertSee('aria-label="Tampilkan password"', false);
});

it('renders the register form with placeholders, strength meter and confirmation check', function (): void {
    $this->withSession(['auth_email' => 'baru@example.com', 'auth_email_verified' => 'baru@example.com'])
        ->get(route('portal.register'))
        ->assertOk()
        ->assertSee('placeholder="Nama sesuai identitas resmi"', false)
        ->assertSee('placeholder="Minimal 8 karakter"', false)
        ->assertSee('placeholder="Ulangi password"', false)
        ->assertSee('data-password-meter', false)
        ->assertSee('data-password-confirms="password"', false)
        ->assertSee('autocomplete="new-password"', false);
});

it('shows validation errors next to the related register fields', function (): void {
    $this->withSession(['auth_email' => 'baru@example.com', 'auth_email_verified' => 'baru@example.com'])
        ->from(route('portal.register'))
        ->followingRedirects()
        ->post(route('portal.register.store'), [
            'name' => '',
            'password' => 'rahasia123',
            'password_confirmation' => 'berbeda123',
        ])
        ->assertSee('id="name-error"', false)
        ->assertSee('id="password-error"', false)
        ->assertSee('Periksa kembali isian yang ditandai merah di bawah.');
});

it('renders the public terms and privacy pages', function (): void {
    $this->get(route('legal.terms'))
        ->assertOk()
        ->assertSee('Syarat &amp; Ketentuan', false)
        ->assertSee(route('legal.privacy'), false);

    $this->get(route('legal.privacy'))
        ->assertOk()
        ->assertSee('Kebijakan Privasi')
        ->assertSee('Kerahasiaan jawaban');
});

it('requires accepting the terms when registering and records the acceptance time', function (): void {
    Role::findOrCreate('peserta', 'web');

    $this->withSession(['auth_email' => 'setuju@example.com', 'auth_email_verified' => 'setuju@example.com'])->post(route('portal.register.store'), [
        'name' => 'Peserta Tanpa Centang',
        'email' => 'tanpa.centang@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('terms');

    $this->post(route('portal.register.store'), [
        'name' => 'Peserta Setuju',
        'email' => 'setuju@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms' => '1',
    ])->assertRedirect(route('home'));

    expect(User::where('email', 'setuju@example.com')->firstOrFail()->terms_accepted_at)->not->toBeNull();
});

it('asks a portal user who has not accepted the terms to do so once, then returns them to their page', function (): void {
    Role::findOrCreate('peserta', 'web');
    $participant = User::create([
        'name' => 'Peserta Google',
        'email' => 'peserta.google@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $participant->assignRole('peserta');

    $this->actingAs($participant)
        ->get(route('home'))
        ->assertRedirect(route('portal.consent'));

    $this->get(route('portal.consent'))
        ->assertOk()
        ->assertSee('Satu langkah lagi, Peserta');

    $this->post(route('portal.consent.store'))
        ->assertSessionHasErrors('terms');

    $this->post(route('portal.consent.store'), ['terms' => '1'])
        ->assertRedirect(route('home'));

    expect($participant->refresh()->terms_accepted_at)->not->toBeNull();

    $this->get(route('home'))->assertOk();
    $this->get(route('portal.consent'))->assertRedirect(route('home'));
});

it('does not ask admin panel accounts to accept the portal terms', function (): void {
    Role::findOrCreate('super_admin', 'web');
    $admin = User::create([
        'name' => 'Admin Sistem',
        'email' => 'admin.sistem@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $admin->assignRole('super_admin');

    expect($admin->needsToAcceptTerms())->toBeFalse();
});

it('offers the same theme choices and navigation shell on the landing page and in the portal', function (): void {
    $assertSharedShell = fn ($response) => $response
        ->assertOk()
        ->assertSee('landing-topbar', false)
        ->assertSee('guest-nav-indicator', false)
        ->assertSee('landing-dock', false)
        ->assertSeeInOrder(['data-theme-choice="light"', 'data-theme-choice="dark"', 'data-theme-choice="system"'], false);

    $assertSharedShell($this->get(route('home')));

    Role::findOrCreate('peserta', 'web');
    $participant = User::create([
        'name' => 'Peserta Tema',
        'email' => 'peserta.tema@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
    ]);
    $participant->forceFill(['terms_accepted_at' => now()])->save();
    $participant->assignRole('peserta');

    $assertSharedShell($this->actingAs($participant)->get(route('home', ['tab' => 'riwayat'])))
        ->assertSee('aria-current="page"', false);
});

it('uses the landing page navigation on the sign-in and password pages', function (string $routeName, string $action): void {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('landing-topbar', false)
        ->assertSee('href="'.route('home').'#cara-kerja"', false)
        ->assertSee('data-theme-choice="dark"', false)
        ->assertSeeInOrder(['nav-cta', $action], false);
})->with([
    'sign in' => ['portal.login', 'Beranda'],
    'forgot password' => ['password.request', 'Masuk'],
]);
