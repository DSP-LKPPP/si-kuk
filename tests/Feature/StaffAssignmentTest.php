<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\ListAssessmentSessions;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\User;
use App\Services\AccountLinkingService;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    foreach (RespondentType::values() as $role) {
        Role::findOrCreate($role, 'web');
    }
});

function staffSession(string $name, string $levelCode = NonLevelOneClusterCatalog::LEVEL_CODE): AssessmentSession
{
    return AssessmentSession::query()->create([
        'questionnaire_type_id' => QuestionnaireType::query()->value('id'),
        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', $levelCode)->value('id'),
        'name' => $name,
        'delivery_mode' => 'tuk_mandiri',
        'status' => 'open',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
    ]);
}

function staffAccount(string $role, array $attributes = []): User
{
    $user = UserFactory::new()->create(['account_status' => 'approved', ...$attributes]);
    $user->forceFill(['terms_accepted_at' => now()])->save();
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

function staffAdmin(): User
{
    Gate::before(fn (User $user): ?bool => $user->hasRole('super_admin') ? true : null);

    return staffAccount('super_admin');
}

test('staff only see and open the sessions they are assigned to', function (string $role): void {
    $assigned = staffSession('Jadwal Tugas Saya');
    $other = staffSession('Jadwal Orang Lain');
    $user = staffAccount($role);
    $assigned->assignStaff($role, [$user->id]);

    $this->actingAs($user)->get(route('home', ['tab' => 'survei']))
        ->assertSee('Jadwal Tugas Saya')
        ->assertDontSee('Jadwal Orang Lain');
    $this->get(route('portal.program.open', $other))->assertSessionHasErrors('survey');
    $this->post(route('portal.program.submit', $other), ['respondent_name' => $user->name])->assertSessionHasErrors('survey');

    $this->assertDatabaseCount('survey_submissions', 0);
})->with(RespondentType::ASSIGNED_STAFF);

test('an assignment only counts for the role it was given', function (): void {
    $session = staffSession('Jadwal Pengawas');
    $user = staffAccount('pelaksana');
    $session->assignStaff('pengawas', [$user->id]);

    $this->actingAs($user)->get(route('portal.program.open', $session))->assertSessionHasErrors('survey');
});

test('tim layanan sees every non level 1 session without an assignment', function (): void {
    staffSession('Jadwal PPK');
    staffSession('Jadwal Dasar', 'level_1');

    $this->actingAs(staffAccount('tim_layanan'))->get(route('home', ['tab' => 'survei']))
        ->assertSee('Jadwal PPK')
        ->assertDontSee('Jadwal Dasar');
});

test('changing your own name or institution never grants access to a session', function (): void {
    $session = staffSession('Lembaga Contoh');
    $user = staffAccount('pelaksana', ['name' => 'Lembaga Contoh', 'institution' => 'Lembaga Contoh']);

    $this->actingAs($user)->get(route('home', ['tab' => 'survei']))->assertOk();
    expect($session->hasRosteredMember($user, 'pelaksana'))->toBeFalse();

    AccountLinkingService::linkUserToLegacyData($user, staffAccount('super_admin')->id);
    expect($session->hasRosteredMember($user, 'pelaksana'))->toBeTrue();
});

test('admins assign staff to many sessions at once', function (): void {
    $levelOne = staffSession('Jadwal Dasar', 'level_1');
    $nonLevelOne = staffSession('Jadwal PPK');
    $pengawas = staffAccount('pengawas');
    $asesor = staffAccount('asesor');
    $levelOne->assignStaff('pengawas', [$pengawas->id]);

    Livewire::actingAs(staffAdmin())
        ->test(ListAssessmentSessions::class)
        ->callTableBulkAction('assign_staff', [$levelOne, $nonLevelOne], ['pengawas' => [$pengawas->id], 'asesor' => [$asesor->id]])
        ->assertHasNoFormErrors()
        ->assertNotified('2 penugasan baru di 2 jadwal');

    expect($levelOne->sessionMembers()->pluck('role')->all())->toBe(['pengawas'])
        ->and($nonLevelOne->sessionMembers()->orderBy('role')->pluck('role')->all())->toBe(['asesor', 'pengawas']);
});

test('sessions without staff can be filtered', function (): void {
    $staffed = staffSession('Lengkap');
    $staffed->assignStaff('asesor', [staffAccount('asesor')->id]);
    $unstaffed = staffSession('Belum Lengkap');
    $levelOne = staffSession('Dasar', 'level_1');

    Livewire::actingAs(staffAdmin())
        ->test(ListAssessmentSessions::class)
        ->filterTable('missing_staff', 'asesor')
        ->assertCanSeeTableRecords([$unstaffed])
        ->assertCanNotSeeTableRecords([$staffed, $levelOne]);
});

test('the edit form adds and removes assigned staff but keeps staff added meanwhile', function (): void {
    $session = staffSession('Jadwal PPK');
    [$removed, $added, $meanwhile] = [staffAccount('asesor'), staffAccount('asesor'), staffAccount('asesor')];
    $session->assignStaff('asesor', [$removed->id], $removed->id);

    $page = Livewire::actingAs(staffAdmin())
        ->test(EditAssessmentSession::class, ['record' => $session->id])
        ->assertSchemaStateSet(['asesor_ids' => [$removed->id]]);
    $session->assignStaff('asesor', [$meanwhile->id]);
    $page->fillForm(['asesor_ids' => [$added->id]])->call('save')->assertHasNoFormErrors();

    expect($session->staff('asesor')->pluck('users.id')->sort()->values()->all())->toBe([$added->id, $meanwhile->id]);
});
