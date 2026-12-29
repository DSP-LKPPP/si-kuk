<?php

declare(strict_types=1);

use App\Enums\Security\RoleName;
use App\Models\User;
use Database\Seeders\Security\RoleSeeder;
use Database\Seeders\Security\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('every role has a dev account that can sign in', function (RoleName $role): void {
    $this->seed([RoleSeeder::class, UserSeeder::class]);

    $user = User::role($role->value)->sole();

    expect($user->account_status)->toBe('approved')
        ->and($user->email)->toEndWith('@survey.test')
        ->and(Hash::check('password', $user->password))->toBeTrue();
})->with(RoleName::cases());

test('seeding again keeps changed passwords and creates no duplicates', function (): void {
    $this->seed([RoleSeeder::class, UserSeeder::class]);
    $user = User::query()->where('email', 'admin@survey.test')->sole();
    $user->update(['password' => 'PasswordBaru#1']);

    $this->seed(UserSeeder::class);

    expect(Hash::check('PasswordBaru#1', $user->refresh()->password))->toBeTrue();
    $this->assertDatabaseCount('users', count(RoleName::cases()));
});

test('dev accounts are never created in production', function (): void {
    $this->seed(RoleSeeder::class);
    $this->app->detectEnvironment(fn (): string => 'production');

    (new UserSeeder)->run();

    $this->assertDatabaseCount('users', 0);
});
