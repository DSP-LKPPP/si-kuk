<?php

declare(strict_types=1);

use App\Integrations\Metabase\Models\ApiUserMapping;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\User;
use App\Notifications\EmailVerificationCode;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Notification::fake();
});

/** Kode dari email terakhir yang dikirim ke alamat tersebut. */
function lastVerificationCode(string $email): string
{
    $code = null;

    Notification::assertSentOnDemand(
        EmailVerificationCode::class,
        function (EmailVerificationCode $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$code): bool {
            if ($notifiable->routes['mail'] !== $email) {
                return false;
            }

            preg_match('/\*\*(\d{6})\*\*/', implode(' ', $notification->toMail($notifiable)->introLines), $matches);
            $code = $matches[1];

            return true;
        },
    );

    return (string) $code;
}

function wrongCodeFor(string $code): string
{
    return $code === '000000' ? '111111' : '000000';
}

test('a registered email continues to the password step', function () {
    UserFactory::new()->create(['email' => 'terdaftar@example.test']);

    $this->post(route('portal.email.check'), ['email' => ' Terdaftar@Example.test '])
        ->assertRedirect(route('portal.login'));

    $this->get(route('portal.login'))
        ->assertOk()
        ->assertSee('terdaftar@example.test')
        ->assertSee('name="password"', false);
});

test('an unknown email must be verified with a code before registration opens', function () {
    $this->post(route('portal.email.check'), ['email' => 'baru@example.test'])
        ->assertRedirect(route('portal.account-missing'));
    $this->get(route('portal.account-missing'))
        ->assertOk()
        ->assertSee('baru@example.test')
        ->assertSee(route('portal.auth.google'), false);
    Notification::assertNothingSent();

    $this->post(route('portal.register.start'))->assertRedirect(route('portal.email.verify'));
    $this->get(route('portal.email.verify'))->assertOk()->assertSee('baru@example.test');
    $this->get(route('portal.register'))->assertRedirect(route('portal.email.verify'));

    $this->post(route('portal.email.verify.store'), ['code' => lastVerificationCode('baru@example.test')])
        ->assertRedirect(route('portal.register'));

    $this->get(route('portal.register'))
        ->assertOk()
        ->assertSee('value="baru@example.test"', false)
        ->assertSee('readonly', false);
});

test('registration uses the checked email even when another email is submitted', function () {
    $this->withSession(['auth_email' => 'baru@example.test', 'auth_email_verified' => 'baru@example.test'])
        ->post(route('portal.register.store'), [
            'name' => 'Peserta Baru',
            'email' => 'orang.lain@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])
        ->assertRedirect(route('home'))
        ->assertSessionMissing('auth_email');

    expect(User::query()->pluck('email')->all())->toBe(['baru@example.test'])
        ->and(User::query()->sole()->email_verified_at)->not->toBeNull();
});

test('a registered email never receives a registration code', function () {
    UserFactory::new()->create(['email' => 'terdaftar@example.test']);

    $this->post(route('portal.email.check'), ['email' => 'terdaftar@example.test']);

    Notification::assertNothingSent();
});

test('registration is rejected when a different email was verified', function () {
    $this->withSession(['auth_email' => 'korban@example.test', 'auth_email_verified' => 'baru@example.test'])
        ->post(route('portal.register.store'), [
            'name' => 'Peserta Baru',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])
        ->assertRedirect(route('portal.email.verify'));

    $this->assertDatabaseCount('users', 0);
});

test('the correct code stops working after five wrong attempts', function () {
    $this->post(route('portal.email.check'), ['email' => 'baru@example.test']);
    $this->post(route('portal.register.start'));
    $code = lastVerificationCode('baru@example.test');

    foreach (range(1, 5) as $attempt) {
        $this->post(route('portal.email.verify.store'), ['code' => wrongCodeFor($code)])->assertSessionHasErrors('code');
    }

    $this->post(route('portal.email.verify.store'), ['code' => $code])->assertSessionHasErrors('code');
    $this->get(route('portal.register'))->assertRedirect(route('portal.email.verify'));
});

test('an expired code is rejected', function () {
    $this->post(route('portal.email.check'), ['email' => 'baru@example.test']);
    $this->post(route('portal.register.start'));
    $code = lastVerificationCode('baru@example.test');

    $this->travel(11)->minutes();

    $this->post(route('portal.email.verify.store'), ['code' => $code])->assertSessionHasErrors('code');
});

test('a code can only be resent after a minute and at most five times per hour', function () {
    $this->post(route('portal.email.check'), ['email' => 'baru@example.test']);
    $this->post(route('portal.register.start'));
    $this->post(route('portal.email.resend'))->assertSessionHasErrors('code');
    Notification::assertSentOnDemandTimes(EmailVerificationCode::class, 1);

    foreach (range(1, 5) as $attempt) {
        $this->travel(61)->seconds();
        $this->post(route('portal.email.resend'));
    }

    Notification::assertSentOnDemandTimes(EmailVerificationCode::class, 5);
});

test('registration cannot be opened or submitted before the email step', function () {
    $this->get(route('portal.register'))->assertRedirect(route('portal.login'));
    $this->post(route('portal.register.store'), ['email' => 'baru@example.test'])
        ->assertRedirect(route('portal.login'));

    $this->assertDatabaseCount('users', 0);
});

test('an invalid email stays on the email step', function () {
    $this->from(route('portal.login'))
        ->post(route('portal.email.check'), ['email' => 'bukan-email'])
        ->assertRedirect(route('portal.login'))
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('auth_email');
});

test('the email can be changed from the password step', function () {
    UserFactory::new()->create(['email' => 'terdaftar@example.test']);

    $this->withSession(['auth_email' => 'terdaftar@example.test'])
        ->get(route('portal.login', ['ganti' => 1]))
        ->assertOk()
        ->assertDontSee('name="password"', false)
        ->assertSessionMissing('auth_email');
});

test('email checks are throttled', function () {
    foreach (range(1, 60) as $attempt) {
        $this->post(route('portal.email.check'), ['email' => "coba{$attempt}@example.test"])->assertRedirect();
    }

    $this->post(route('portal.email.check'), ['email' => 'coba61@example.test'])->assertTooManyRequests();
});

test('the login page only offers signing in', function () {
    $this->get(route('portal.login'))
        ->assertOk()
        ->assertSee('Masuk ke akun Anda')
        ->assertDontSee(route('portal.auth.google'), false)
        ->assertDontSee(route('portal.register'), false);
});

test('registration choices are closed without a checked email or for a registered one', function () {
    UserFactory::new()->create(['email' => 'terdaftar@example.test']);

    $this->get(route('portal.account-missing'))->assertRedirect(route('portal.login'));
    $this->post(route('portal.register.start'))->assertRedirect(route('portal.login'));
    $this->withSession(['auth_email' => 'terdaftar@example.test'])
        ->post(route('portal.register.start'))
        ->assertRedirect(route('portal.login'));

    Notification::assertNothingSent();
});

test('a metabase account is told to create a password until its first login', function () {
    $user = UserFactory::new()->create(['email' => 'ppsdm@example.test']);
    ApiUserMapping::query()->create([
        'provider_id' => ApiProvider::query()->create(['code' => 'metabase', 'name' => 'Metabase'])->id,
        'user_id' => $user->id,
        'external_id' => '9',
    ]);
    $this->withSession(['auth_email' => 'ppsdm@example.test']);

    $this->get(route('portal.login'))
        ->assertSee('Baru pertama kali masuk?')
        ->assertSee(route('portal.auth.google'), false);
    $this->get(route('password.request'))->assertSee('value="ppsdm@example.test"', false);

    $user->forceFill(['last_login_at' => now()])->save();
    $this->get(route('portal.login'))
        ->assertDontSee('Baru pertama kali masuk?')
        ->assertDontSee(route('portal.auth.google'), false);
});

test('an account created with google can still sign in with google', function () {
    $user = UserFactory::new()->create(['email' => 'google@example.test']);
    $user->socialAccounts()->create(['provider' => 'google', 'provider_user_id' => '1', 'provider_email' => 'google@example.test']);

    $this->withSession(['auth_email' => 'google@example.test'])
        ->get(route('portal.login'))
        ->assertSee(route('portal.auth.google'), false);
});

test('public pages lead to signing in instead of registering', function (string $routeName) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee(route('portal.login'), false)
        ->assertDontSee(route('portal.register'), false)
        ->assertDontSee(route('portal.auth.google'), false)
        ->assertDontSee('Buat akun baru');
})->with(['home', 'legal.terms', 'legal.privacy']);

test('the fixed code works only during local development without real mail', function (string $environment, string $mailer, bool $isShown): void {
    app()->detectEnvironment(fn (): string => $environment);
    config(['mail.default' => $mailer]);
    $this->withoutMiddleware(PreventRequestForgery::class);
    $this->post(route('portal.email.check'), ['email' => 'baru@example.test']);
    $this->post(route('portal.register.start'))->assertRedirect(route('portal.email.verify'));

    $page = $this->get(route('portal.email.verify'))->assertOk();
    $isShown ? $page->assertSee('Mode lokal') : $page->assertDontSee('Mode lokal');

    if ($isShown) {
        expect(lastVerificationCode('baru@example.test'))->toBe('123456');
        $this->post(route('portal.email.verify.store'), ['code' => '123456'])->assertSessionHasNoErrors();
        $this->get(route('portal.register'))->assertOk();
    } else {
        expect(lastVerificationCode('baru@example.test'))->not->toBe('123456');
    }
})->with([
    'local with log mailer' => ['local', 'log', true],
    'local with real mail' => ['local', 'smtp', false],
    'production with log mailer' => ['production', 'log', false],
]);
