<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['peserta', 'super_admin'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
});

function userWithRole(string $role): User
{
    $user = User::create([
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'password' => 'password',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $user->assignRole($role);

    return $user;
}

test('super admin is redirected to the admin panel after logging in', function (): void {
    $admin = userWithRole('super_admin');

    $this->post(route('portal.login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('filament.admin.pages.dashboard'));
});

test('super admin returns to the intended admin page after logging in', function (): void {
    $admin = userWithRole('super_admin');

    $this->get('/admin/assessment-sessions')->assertRedirect();

    $this->post(route('portal.login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(url('/admin/assessment-sessions'));
});

test('peserta is redirected to the portal after logging in, even with an admin intended url', function (): void {
    $peserta = userWithRole('peserta');

    $this->withSession(['url.intended' => url('/admin')])
        ->post(route('portal.login.store'), ['email' => $peserta->email, 'password' => 'password'])
        ->assertRedirect(route('home'));
});

test('logged in users opening the login page are sent to their own home', function (string $role, string $expectedRoute): void {
    $this->actingAs(userWithRole($role))
        ->get(route('portal.login'))
        ->assertRedirect(route($expectedRoute));
})->with([
    'super admin' => ['super_admin', 'filament.admin.pages.dashboard'],
    'peserta' => ['peserta', 'home'],
]);

test('super admin opening the portal home is sent to the admin panel', function (): void {
    $this->actingAs(userWithRole('super_admin'))
        ->get(route('home'))
        ->assertRedirect(route('filament.admin.pages.dashboard'));
});

test('peserta opening the admin panel is sent back to the portal instead of a 403', function (): void {
    $this->actingAs(userWithRole('peserta'))
        ->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(route('home'));
});

test('peserta calling admin json endpoints still receives 403', function (): void {
    $this->actingAs(userWithRole('peserta'))
        ->postJson(route('admin.survey-forms.store'))
        ->assertForbidden();
});

test('guest opening the admin panel is sent to the portal login', function (): void {
    $this->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect();

    $this->get(filament()->getLoginUrl())
        ->assertRedirect(route('portal.login'));
});
