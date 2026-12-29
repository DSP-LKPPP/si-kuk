<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

function createPortalUser(): User
{
    return User::create([
        'name' => 'Peserta Reset',
        'email' => 'peserta.reset@example.com',
        'password' => 'PasswordLama#2026',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
}

it('links the login page to the forgot password page', function (): void {
    $user = createPortalUser();

    $this->withSession(['auth_email' => $user->email])
        ->get(route('portal.login'))
        ->assertOk()
        ->assertSee(route('password.request'), false);

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Lupa password?')
        ->assertSee(route('password.email'), false);
});

it('applies the saved theme in the head before the page renders', function (string $routeName): void {
    $this->withSession(['auth_email' => 'baru@example.com', 'auth_email_verified' => 'baru@example.com'])
        ->get(route($routeName))
        ->assertOk()
        ->assertSeeInOrder(['<head>', 'kuk-theme', '</head>', '<body'], false);
})->with(['portal.login', 'portal.register', 'password.request']);

it('sends a reset link to a registered email', function (): void {
    Notification::fake();
    $user = createPortalUser();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect()
        ->assertSessionHas('reset_link_sent', true);

    Notification::assertSentTo($user, ResetPassword::class);
});

it('shows the same confirmation for an unknown email without sending anything', function (): void {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'tidak-ada@example.test'])
        ->assertRedirect()
        ->assertSessionHas('reset_link_sent', true);

    Notification::assertNothingSent();
});

it('resets the password with a valid token', function (): void {
    $user = createPortalUser();
    $token = Password::createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('Buat password baru');

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru#2026',
        'password_confirmation' => 'PasswordBaru#2026',
    ])
        ->assertRedirect(route('portal.login'))
        ->assertSessionHas('status');

    expect(Hash::check('PasswordBaru#2026', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid reset token and keeps the old password', function (): void {
    $user = createPortalUser();

    $this->from(route('password.reset', ['token' => 'salah', 'email' => $user->email]))
        ->post(route('password.update'), [
            'token' => 'salah',
            'email' => $user->email,
            'password' => 'PasswordBaru#2026',
            'password_confirmation' => 'PasswordBaru#2026',
        ])
        ->assertSessionHasErrors('email');

    expect(Hash::check('PasswordLama#2026', $user->fresh()->password))->toBeTrue();
});
