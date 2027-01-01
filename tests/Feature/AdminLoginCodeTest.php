<?php

declare(strict_types=1);

use App\Enums\Security\LoginCodeStatus;
use App\Filament\Resources\LoginCodes\Livewire\LoginCodeRequestAlert;
use App\Filament\Resources\LoginCodes\LoginCodeResource;
use App\Filament\Resources\LoginCodes\Pages\ManageLoginCodes;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\LoginCode;
use App\Models\LoginCodeRequest;
use App\Models\User;
use App\Services\LoginCodeService;
use App\Support\LoginCodePulse;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['peserta', 'admin', 'super_admin'] as $role) {
        Role::findOrCreate($role, 'web');
    }

    Role::findByName('admin')->givePermissionTo(
        Permission::findOrCreate('Update:User', 'web'),
        Permission::findOrCreate('ViewAny:User', 'web'),
        Permission::findOrCreate('View:User', 'web'),
    );
});

function accountWithRole(string $role, string $email): User
{
    $user = UserFactory::new()->create(['email' => $email, 'account_status' => 'approved']);
    $user->forceFill(['terms_accepted_at' => now()])->save();

    return $user->assignRole($role);
}

function submitLoginCode(string $code, string $email = 'budi@example.test'): TestResponse
{
    return test()->withSession(['auth_email' => $email, 'auth_email_verification_started' => $email])->post(route('portal.login-code.store'), ['code' => $code]);
}

test('a user signs in with the code from the admin and can set a new password', function (): void {
    $user = accountWithRole('peserta', 'budi@example.test');
    $code = resolve(LoginCodeService::class)->issue('Budi@Example.test', accountWithRole('admin', 'admin@example.test'));

    expect($code)->toMatch('/^[0-9]{6}$/')
        ->and(LoginCode::query()->sole()->code_hash)->not->toContain($code);

    submitLoginCode($code)->assertRedirect(route('portal.password.setup'));
    $this->assertAuthenticatedAs($user);
    expect(LoginCode::query()->sole()->status())->toBe(LoginCodeStatus::Used);

    $this->get(route('portal.password.setup'))->assertOk()->assertSee('kode dari admin');
    $this->post(route('portal.password.setup.store'), ['password' => 'Rahasia-Baru-9', 'password_confirmation' => 'Rahasia-Baru-9'])
        ->assertSessionHasNoErrors();
    expect(Hash::check('Rahasia-Baru-9', $user->fresh()->password))->toBeTrue();

    $this->post(route('portal.password.setup.store'), ['password' => 'Lain-Lagi-99', 'password_confirmation' => 'Lain-Lagi-99'])
        ->assertForbidden();
});

test('setting a password without the old one is only possible shortly after using a code', function (): void {
    accountWithRole('peserta', 'budi@example.test');
    $code = resolve(LoginCodeService::class)->issue('budi@example.test', accountWithRole('admin', 'admin@example.test'));
    submitLoginCode($code);

    $this->travel(16)->minutes();

    $this->post(route('portal.password.setup.store'), ['password' => 'Rahasia-Baru-9', 'password_confirmation' => 'Rahasia-Baru-9'])
        ->assertForbidden();
});

test('a code can only be used once', function (): void {
    accountWithRole('peserta', 'budi@example.test');
    $code = resolve(LoginCodeService::class)->issue('budi@example.test', accountWithRole('admin', 'admin@example.test'));
    submitLoginCode($code);
    auth()->logout();

    submitLoginCode($code)->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('a code stops working after five minutes', function (int $seconds, bool $isAccepted): void {
    accountWithRole('peserta', 'budi@example.test');
    $code = resolve(LoginCodeService::class)->issue('budi@example.test', accountWithRole('admin', 'admin@example.test'));

    $this->travel($seconds)->seconds();
    submitLoginCode($code);

    expect(auth()->check())->toBe($isAccepted);
})->with(['sebelum 5 menit' => [290, true], 'sesudah 5 menit' => [301, false]]);

test('three wrong codes burn the code and warn the admin until a new one is made', function (): void {
    accountWithRole('peserta', 'budi@example.test');
    $admin = accountWithRole('admin', 'admin@example.test');
    LoginCode::factory()->create(['email' => 'budi@example.test', 'user_id' => User::query()->where('email', 'budi@example.test')->value('id')]);

    submitLoginCode('000001')->assertSessionHasErrors(['code' => 'Kode belum sesuai. Sisa percobaan: 2.']);
    submitLoginCode('000002')->assertSessionHasErrors(['code' => 'Kode belum sesuai. Sisa percobaan: 1.']);
    expect(LoginCodeResource::getNavigationBadge())->toBeNull();
    submitLoginCode('000003')->assertSessionHasErrors(['code' => 'Kode salah 3 kali dan sudah hangus. Minta kode baru kepada admin.']);

    // Kode yang benar pun tidak berlaku lagi.
    submitLoginCode('123456')->assertSessionHasErrors('code');
    $this->assertGuest();
    expect(LoginCodeResource::getNavigationBadge())->toBe('1');

    $this->actingAs($admin);
    Livewire::test(ManageLoginCodes::class)
        ->assertSee('Salah memasukkan kode 3 kali')
        ->callTableAction('reissue_login_code', LoginCode::query()->sole(), ['is_identity_checked' => true])
        ->assertHasNoTableActionErrors()
        ->assertDontSee('Salah memasukkan kode 3 kali');

    expect(LoginCodeResource::getNavigationBadge())->toBeNull()
        ->and(LoginCode::query()->count())->toBe(2);
});

test('a new code replaces the previous one', function (): void {
    accountWithRole('peserta', 'budi@example.test');
    $admin = accountWithRole('admin', 'admin@example.test');
    $this->travelTo(now()->startOfMinute());
    LoginCode::factory()->create(['email' => 'budi@example.test', 'user_id' => User::query()->where('email', 'budi@example.test')->value('id')]);
    $newCode = resolve(LoginCodeService::class)->issue('budi@example.test', $admin);

    expect(LoginCode::query()->oldest('id')->first()->status())->toBe(LoginCodeStatus::Replaced);
    submitLoginCode($newCode)->assertRedirect(route('portal.password.setup'));
});

test('an email without an account continues to registration and stays unverified', function (): void {
    $code = resolve(LoginCodeService::class)->issue('baru@example.test', accountWithRole('admin', 'admin@example.test'));

    submitLoginCode($code, 'baru@example.test')->assertRedirect(route('portal.register'));
    $this->assertGuest();
    $this->get(route('portal.register'))->assertOk()->assertSee('baru@example.test');
    expect(session('auth_email_verified_by_admin'))->toBe('baru@example.test');
});

test('a registration code does not open an account created afterwards', function (): void {
    $code = resolve(LoginCodeService::class)->issue('budi@example.test', accountWithRole('admin', 'admin@example.test'));
    accountWithRole('super_admin', 'budi@example.test');

    submitLoginCode($code)->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('codes that could take over a stronger or inactive account are refused', function (string $creatorRole, string $targetRole, string $status, bool $isAllowed): void {
    $creator = accountWithRole($creatorRole, 'creator@example.test');
    $target = accountWithRole($targetRole, 'budi@example.test');
    $target->forceFill(['account_status' => $status])->save();

    $issue = fn (): string => resolve(LoginCodeService::class)->issue('budi@example.test', $creator);

    $isAllowed ? expect($issue())->toHaveLength(6) : expect($issue)->toThrow(DomainException::class);
})->with([
    'admin untuk admin lain' => ['admin', 'admin', 'approved', false],
    'admin untuk super admin' => ['admin', 'super_admin', 'approved', false],
    'super admin untuk admin' => ['super_admin', 'admin', 'approved', true],
    'akun ditangguhkan' => ['admin', 'peserta', 'suspended', false],
]);

test('an admin cannot make a code for their own account', function (): void {
    $admin = accountWithRole('super_admin', 'admin@example.test');

    resolve(LoginCodeService::class)->issue('admin@example.test', $admin);
})->throws(DomainException::class);

test('an account suspended after the code was made cannot sign in', function (): void {
    $user = accountWithRole('peserta', 'budi@example.test');
    $code = resolve(LoginCodeService::class)->issue('budi@example.test', accountWithRole('admin', 'admin@example.test'));
    $user->forceFill(['account_status' => 'suspended'])->save();

    submitLoginCode($code)->assertRedirect(route('portal.login'));
    $this->assertGuest();
});

test('only five codes per hour can be made for one email', function (): void {
    $admin = accountWithRole('admin', 'admin@example.test');
    LoginCode::factory()->count(5)->create(['email' => 'budi@example.test']);

    expect(fn () => resolve(LoginCodeService::class)->issue('budi@example.test', $admin))->toThrow(DomainException::class);

    $this->travel(61)->minutes();
    expect(resolve(LoginCodeService::class)->issue('budi@example.test', $admin))->toHaveLength(6);
});

test('the admin must confirm the identity before a code is made', function (): void {
    $this->actingAs(accountWithRole('admin', 'admin@example.test'));

    Livewire::test(ManageLoginCodes::class)
        ->callAction('issue_login_code', ['email' => 'budi@example.test', 'is_identity_checked' => false])
        ->assertHasActionErrors(['is_identity_checked']);
    expect(LoginCode::query()->count())->toBe(0);

    Livewire::test(ManageLoginCodes::class)
        ->callAction('issue_login_code', ['email' => 'budi@example.test', 'is_identity_checked' => true])
        ->assertHasNoActionErrors()
        ->assertNotified();
    expect(LoginCode::query()->sole()->email)->toBe('budi@example.test');
});

test('the user page offers the code only for accounts the admin may help', function (): void {
    $participant = accountWithRole('peserta', 'budi@example.test');
    $superAdmin = accountWithRole('super_admin', 'super@example.test');
    $this->actingAs(accountWithRole('admin', 'admin@example.test'));

    Livewire::test(ViewUser::class, ['record' => $superAdmin->getKey()])->assertActionHidden('issue_login_code');
    Livewire::test(ViewUser::class, ['record' => $participant->getKey()])
        ->callAction('issue_login_code', ['is_identity_checked' => true])
        ->assertHasNoActionErrors();

    expect(LoginCode::query()->sole()->user_id)->toBe($participant->id);
});

test('an admin without permission to change users cannot open the codes', function (): void {
    Role::findByName('admin')->revokePermissionTo('Update:User');

    $this->actingAs(accountWithRole('admin', 'admin@example.test'))
        ->get(LoginCodeResource::getUrl())->assertForbidden();
});

test('a failing mail server points the user to the admin code', function (): void {
    accountWithRole('peserta', 'budi@example.test');
    Password::shouldReceive('sendResetLink')->once()->andThrow(new RuntimeException('SMTP down'));
    Password::shouldReceive('getUser')->once()->andReturn(null);

    $this->from(route('password.request'))->post(route('password.email'), ['email' => 'budi@example.test'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors('email');

    $this->get(route('password.request'))->assertOk()->assertSee(route('portal.login-code.request'));
    $this->get(route('portal.login-code'))->assertOk()->assertSee('budi@example.test');
});

test('admins who may help the account see the code with a countdown', function (): void {
    accountWithRole('peserta', 'budi@example.test');
    $creator = accountWithRole('admin', 'admin@example.test');
    $code = resolve(LoginCodeService::class)->issue('budi@example.test', $creator);
    expect(LoginCode::query()->sole()->code_encrypted)->not->toContain($code);

    foreach ([$creator, accountWithRole('admin', 'other@example.test')] as $viewer) {
        $this->actingAs($viewer);
        Livewire::test(ManageLoginCodes::class)->assertSee($code)->assertSeeHtml('data-seconds="300"');
    }

    $this->travel(301)->seconds();
    Livewire::test(ManageLoginCodes::class)->assertSee('Waktunya habis sebelum kode dipakai.')->assertDontSeeHtml('data-code="'.$code.'"');
});

test('a code for a stronger account stays hidden from a regular admin', function (): void {
    accountWithRole('super_admin', 'target@example.test');
    $code = resolve(LoginCodeService::class)->issue('target@example.test', accountWithRole('super_admin', 'super@example.test'));

    $this->actingAs(accountWithRole('admin', 'admin@example.test'));
    Livewire::test(ManageLoginCodes::class)->assertDontSee($code)->assertSee('••••••');
});

test('an unregistered email must try the email verification before asking an admin', function (): void {
    $this->post(route('portal.email.check'), ['email' => 'baru@example.test']);
    $this->get(route('portal.account-missing'))->assertOk()->assertDontSee('Pakai kode dari admin');
    $this->post(route('portal.login-code.request'))->assertRedirect(route('portal.account-missing'));
    $this->get(route('portal.login-code'))->assertRedirect(route('portal.account-missing'));
    expect(LoginCodeRequest::query()->count())->toBe(0);

    Notification::shouldReceive('route')->andThrow(new RuntimeException('SMTP down'));
    $this->post(route('portal.register.start'))->assertRedirect(route('portal.email.verify'));
    $this->get(route('portal.email.verify'))->assertOk()
        ->assertSee('Email sedang tidak dapat dikirim')->assertSee('Pakai kode dari admin');

    $this->post(route('portal.login-code.request'))->assertRedirect(route('portal.login-code'));
    $this->post(route('portal.login-code.request'));
    $this->get(route('portal.login-code'))->assertOk()->assertSeeHtml('data-code-state="pending"');
    expect(LoginCodeRequest::query()->pending()->sole()->email)->toBe('baru@example.test');
});

test('an admin answers a request with a code', function (): void {
    accountWithRole('peserta', 'budi@example.test')->forceFill(['phone' => '081200001111'])->save();
    $this->withSession(['auth_email' => 'budi@example.test'])->post(route('portal.login-code.request'));
    $this->getJson(route('portal.login-code.status'))->assertExactJson(['state' => 'pending']);
    $codeRequest = LoginCodeRequest::query()->sole();

    $this->actingAs(accountWithRole('admin', 'admin@example.test'));
    expect(LoginCodeResource::getNavigationBadge())->toBe('1');
    Livewire::test(ManageLoginCodes::class)
        ->assertSee('081200001111')
        ->callAction('issueForRequest', ['is_identity_checked' => true], ['request' => $codeRequest->id])
        ->assertHasNoActionErrors()
        ->assertDontSee('081200001111');

    expect(LoginCodeResource::getNavigationBadge())->toBeNull()
        ->and(resolve(LoginCodeService::class)->requestState('budi@example.test'))->toBe('ready');
});

test('a rejected requester sees it and may ask again', function (): void {
    accountWithRole('peserta', 'budi@example.test');
    $codeRequest = LoginCodeRequest::factory()->create(['email' => 'budi@example.test']);

    $this->actingAs(accountWithRole('admin', 'admin@example.test'));
    Livewire::test(ManageLoginCodes::class)->callAction('rejectRequest', arguments: ['request' => $codeRequest->id]);
    auth()->logout();

    $this->withSession(['auth_email' => 'budi@example.test'])->get(route('portal.login-code'))->assertSeeHtml('data-code-state="rejected"');
    $this->post(route('portal.login-code.request'));
    expect(LoginCodeRequest::query()->pending()->count())->toBe(1)
        ->and(LoginCode::query()->count())->toBe(0);
});

test('a request nobody answers is dropped after an hour', function (): void {
    LoginCodeRequest::factory()->create(['email' => 'budi@example.test']);

    $this->travel(61)->minutes();

    expect(LoginCodeRequest::query()->pending()->count())->toBe(0)
        ->and(resolve(LoginCodeService::class)->requestState('budi@example.test'))->toBe('none');
});

test('admins are notified once about a new request', function (): void {
    $this->actingAs(accountWithRole('admin', 'admin@example.test'));
    $alert = Livewire::test(LoginCodeRequestAlert::class)->call('check')->assertNotNotified();

    LoginCodeRequest::factory()->create();
    $alert->call('check')->assertNotified('Ada permintaan kode masuk')->assertDispatched('refresh-sidebar');
    session()->forget('filament.notifications');
    $alert->call('check')->assertNotNotified();

    $this->get(LoginCodeResource::getUrl())->assertOk()->assertSeeHtml('data-pulse-url=')->assertDontSeeHtml('wire:poll');
});

test('waiting pages only ask one small question until a code or request changes', function (): void {
    $admin = accountWithRole('admin', 'admin@example.test');
    $service = resolve(LoginCodeService::class);
    $pulse = fn (): string => $this->getJson(LoginCodePulse::url())->assertOk()->json('version');
    $seen = [$pulse()];

    $service->request('baru@example.test', null);
    $seen[] = $pulse();
    $service->reject(LoginCodeRequest::query()->sole(), $admin);
    $seen[] = $pulse();
    $service->issue('baru@example.test', $admin);
    $seen[] = $pulse();
    $service->verify('baru@example.test', 'salah', null);
    $seen[] = $pulse();

    expect(array_unique($seen))->toHaveCount(5)->and($pulse())->toBe(end($seen));

    DB::enableQueryLog();
    $pulse();
    expect(DB::getQueryLog())->toBeEmpty();
    $this->getJson(route('login-codes.pulse'))->assertForbidden();
});
