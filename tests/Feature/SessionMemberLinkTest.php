<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessions\Pages\ViewAssessmentSession;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PelaksanaRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PengawasRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PesertaRelationManager;
use App\Filament\Resources\Users\UserResource;
use App\Models\AssessmentSession;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->session = AssessmentSession::query()->create(['name' => 'Ujian', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open']);
    $viewer = UserFactory::new()->create(['account_status' => 'approved']);
    $viewer->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($viewer);
});

function memberTable(AssessmentSession $session, string $manager): Testable
{
    return Livewire::test($manager, ['ownerRecord' => $session, 'pageClass' => ViewAssessmentSession::class])->loadTable();
}

function addLinkedMember(AssessmentSession $session, string $role): User
{
    $user = UserFactory::new()->create();
    $session->sessionMembers()->create(['user_id' => $user->id, 'full_name' => $user->name, 'role' => $role]);

    return $user;
}

it('links the name to the account of', function (string $role, string $manager): void {
    Gate::before(fn (): bool => true);
    $user = addLinkedMember($this->session, $role);

    memberTable($this->session, $manager)->assertSee($user->name)
        ->assertSeeHtml('href="'.UserResource::getUrl('view', ['record' => $user]).'"');
    $this->get(UserResource::getUrl('view', ['record' => $user]))->assertSuccessful();
})->with([
    ['peserta', PesertaRelationManager::class],
    ['pengawas', PengawasRelationManager::class],
    ['pelaksana', PelaksanaRelationManager::class],
]);

it('shows a plain name when the person has no account', function (): void {
    Gate::before(fn (): bool => true);
    $this->session->sessionMembers()->create(['full_name' => 'Tanpa Akun', 'role' => 'pengawas']);

    memberTable($this->session, PengawasRelationManager::class)->assertSee('Tanpa Akun')->assertDontSeeHtml('/admin/users/');
});

it('shows a plain name to viewers who may not open user accounts', function (): void {
    Gate::before(fn (User $viewer, string $ability, array $arguments): bool => ($arguments[0] ?? null) !== User::class);
    $user = addLinkedMember($this->session, 'peserta');

    memberTable($this->session, PesertaRelationManager::class)->assertSee($user->name)->assertDontSeeHtml('/admin/users/');
});
