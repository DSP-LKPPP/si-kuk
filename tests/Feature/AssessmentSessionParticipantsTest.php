<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessionMembers\Pages\ListAssessmentSessionMembers;
use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\AssessmentSessions\RelationManagers\IssuesRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PelaksanaRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PengawasRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PesertaRelationManager;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function createParticipantTestSession(): AssessmentSession
{
    $type = QuestionnaireType::query()->create([
        'code' => 'participant-test-type',
        'name' => 'Kuesioner Tes Peserta',
        'is_active' => true,
    ]);

    $level = QuestionnaireLevel::query()->create([
        'code' => 'participant-test-level',
        'name' => 'Level Tes Peserta',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    return AssessmentSession::query()->create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => 'Ujian Tes Peserta',
        'delivery_mode' => 'online',
        'status' => 'open',
    ]);
}

function createParticipantTestAdmin(array $permissions, string $role = 'admin'): User
{
    $admin = User::query()->create([
        'name' => 'Administrator Tes',
        'email' => "admin-participant-test-{$role}@example.test",
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->assignRole(Role::findOrCreate($role, 'web'));

    foreach ($permissions as $permissionName) {
        $admin->givePermissionTo(Permission::findOrCreate($permissionName, 'web'));
    }

    return $admin;
}

test('admin can add a participant without an account from the assessment session', function (): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
        'Create:AssessmentSession',
        'Update:AssessmentSession',
    ]);

    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertOk()
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'full_name' => 'Peserta Tanpa Akun',
            'identity_number' => '317400000001',
            'email' => 'peserta@example.test',
            'attendance_status' => 'terdaftar',
        ])
        ->assertNotified();

    $member = AssessmentSessionMember::query()->sole();

    expect($member->assessment_session_id)->toBe($session->id)
        ->and($member->user_id)->toBeNull()
        ->and($member->role)->toBe('peserta')
        ->and($member->full_name)->toBe('Peserta Tanpa Akun');
});

test('admin can add a proctor or organizer without an account from the assessment session', function (string $role, string $name): void {
    $session = createParticipantTestSession();
    $relationManager = $role === 'pengawas'
        ? PengawasRelationManager::class
        : PelaksanaRelationManager::class;
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
        'Create:AssessmentSession',
    ]);

    Livewire::actingAs($admin)
        ->test($relationManager, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertOk()
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'full_name' => $name,
            'identity_number' => '317400000010',
            'email' => strtolower($role).'@example.test',
            'attendance_status' => 'terdaftar',
        ])
        ->assertNotified();

    $member = AssessmentSessionMember::query()->sole();

    expect($member->assessment_session_id)->toBe($session->id)
        ->and($member->user_id)->toBeNull()
        ->and($member->role)->toBe($role)
        ->and($member->full_name)->toBe($name);
})->with([
    'proctor' => ['pengawas', 'Pengawas Tanpa Akun'],
    'organizer' => ['pelaksana', 'Penyelenggara Tanpa Akun'],
]);

test('admin can add a participant from the questionnaire respondent directory', function (): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
        'Create:AssessmentSession',
    ]);
    $linkedUser = User::query()->create([
        'name' => 'Responden Direktori',
        'email' => 'direktori@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $form = SurveyForm::query()->create([
        'code' => 'participant-directory-test-form',
        'name' => 'Form Direktori Peserta',
        'audience' => 'peserta',
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::query()->create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
    ]);
    $submission = SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'respondent_type' => 'peserta',
        'respondent_name' => 'Responden Direktori',
        'respondent_email' => 'direktori@example.test',
        'identity_number' => '317400000011',
        'user_id' => $linkedUser->id,
        'status' => 'submitted',
    ]);

    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertOk()
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'respondent_submission_id' => (string) $submission->id,
        ])
        ->assertNotified();

    $member = AssessmentSessionMember::query()->sole();

    expect($member->user_id)->toBe($linkedUser->id)
        ->and($member->identity_number)->toBe('317400000011')
        ->and($member->email)->toBe('direktori@example.test')
        ->and($member->full_name)->toBe('Responden Direktori');
});

test('super admin can add a participant from a registered account with the participant role', function (): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
        'Create:AssessmentSession',
        'ViewAny:AssessmentSessionMember',
        'Create:AssessmentSessionMember',
    ], 'super_admin');
    $participant = User::query()->create([
        'name' => 'Peserta Berakun',
        'email' => 'peserta-berakun@example.test',
        'identity_number' => '317400000031',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $participant->assignRole(Role::findOrCreate('peserta', 'web'));

    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertOk()
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'respondent_submission_id' => 'user:'.$participant->id,
        ])
        ->assertHasNoFormErrors()
        ->assertNotified();

    $member = AssessmentSessionMember::query()->sole();

    expect($member->user_id)->toBe($participant->id)
        ->and($member->role)->toBe('peserta')
        ->and($member->full_name)->toBe('Peserta Berakun')
        ->and($member->email)->toBe('peserta-berakun@example.test');
});

test('accounts without the matching role or approval cannot be added as participants', function (string $roleName, string $accountStatus): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
        'Create:AssessmentSession',
        'ViewAny:AssessmentSessionMember',
        'Create:AssessmentSessionMember',
    ], 'super_admin');
    $account = User::query()->create([
        'name' => 'Akun Tidak Valid',
        'email' => 'akun-tidak-valid@example.test',
        'password' => 'password',
        'account_status' => $accountStatus,
    ]);
    $account->assignRole(Role::findOrCreate($roleName, 'web'));

    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'respondent_submission_id' => 'user:'.$account->id,
            'full_name' => 'Akun Tidak Valid',
        ])
        ->assertHasFormErrors(['respondent_submission_id']);

    expect(AssessmentSessionMember::query()->count())->toBe(0);
})->with([
    'other role' => ['pengawas', 'approved'],
    'pending account' => ['peserta', 'pending'],
]);

test('only super admins can add participants from registered accounts', function (): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
        'Create:AssessmentSession',
        'ViewAny:AssessmentSessionMember',
        'Create:AssessmentSessionMember',
    ]);
    $participant = User::query()->create([
        'name' => 'Peserta Berakun Admin',
        'email' => 'peserta-berakun-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $participant->assignRole(Role::findOrCreate('peserta', 'web'));

    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'respondent_submission_id' => 'user:'.$participant->id,
            'full_name' => 'Peserta Berakun Admin',
        ])
        ->assertHasFormErrors(['respondent_submission_id']);

    expect(AssessmentSessionMember::query()->count())->toBe(0);
});

test('admin can add proctors and organizers from the matching respondent directory', function (string $role, string $name): void {
    $session = createParticipantTestSession();
    $relationManager = $role === 'pengawas'
        ? PengawasRelationManager::class
        : PelaksanaRelationManager::class;
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
        'Create:AssessmentSession',
    ]);
    $form = SurveyForm::query()->create([
        'code' => 'staff-directory-'.$role.'-form',
        'name' => 'Form Direktori '.ucfirst($role),
        'audience' => $role,
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::query()->create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
    ]);
    $submission = SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'respondent_type' => $role,
        'respondent_name' => $name,
        'respondent_email' => strtolower($role).'@example.test',
        'identity_number' => '317400000020',
        'status' => 'submitted',
    ]);

    Livewire::actingAs($admin)
        ->test($relationManager, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertOk()
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'respondent_submission_id' => (string) $submission->id,
        ])
        ->assertNotified();

    $member = AssessmentSessionMember::query()->sole();

    expect($member->role)->toBe($role)
        ->and($member->full_name)->toBe($name)
        ->and($member->identity_number)->toBe('317400000020');
})->with([
    'proctor' => ['pengawas', 'Pengawas Direktori'],
    'organizer' => ['pelaksana', 'Penyelenggara Direktori'],
]);

test('combined respondent lists include questionnaire-only records and mask identity numbers for non-super-admins', function (): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
    ]);
    $session->sessionMembers()->create([
        'full_name' => 'Peserta Tanpa Respons',
        'identity_number' => '317400000030',
        'role' => 'peserta',
        'attendance_status' => 'hadir',
    ]);
    $form = SurveyForm::query()->create([
        'code' => 'combined-respondent-test-form',
        'name' => 'Form Gabungan Responden',
        'audience' => 'pengawas',
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::query()->create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
    ]);
    SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'pengawas',
        'respondent_name' => 'Pengawas Respons Saja',
        'status' => 'submitted',
    ]);

    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertOk()
        ->assertSeeText('Peserta Tanpa Respons')
        ->assertSeeText('Belum mengisi')
        ->assertSeeText('NIK/NIP: ********0030')
        ->assertDontSee('317400000030')
        ->assertDontSee('Sinkronkan Akun')
        ->assertDontSee('Kaitkan Akun')
        ->assertDontSee('Jumlah Respons')
        ->assertDontSee('Status Daftar');

    $superAdmin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
    ], 'super_admin');

    Livewire::actingAs($superAdmin)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertSeeText('NIK/NIP: 317400000030');

    Livewire::actingAs($admin)
        ->test(PengawasRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertOk()
        ->assertSeeText('Pengawas Respons Saja')
        ->assertSeeText('Sudah mengisi');
});

test('respondent tables filter by questionnaire and attendance status', function (): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
    ]);

    $session->sessionMembers()->createMany([
        [
            'full_name' => 'Peserta Sudah Mengisi',
            'identity_number' => '317400000031',
            'role' => 'peserta',
            'attendance_status' => 'hadir',
        ],
        [
            'full_name' => 'Peserta Belum Mengisi',
            'identity_number' => '317400000032',
            'role' => 'peserta',
            'attendance_status' => 'belum hadir',
        ],
    ]);

    $form = SurveyForm::query()->create([
        'code' => 'respondent-filter-test-form',
        'name' => 'Form Filter Responden',
        'audience' => 'peserta',
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::query()->create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
    ]);
    SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'peserta',
        'respondent_name' => 'Peserta Sudah Mengisi',
        'identity_number' => '317400000031',
        'status' => 'submitted',
    ]);

    $table = Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->filterTable('questionnaire_status', 'submitted')
        ->assertSeeText('Peserta Sudah Mengisi')
        ->assertDontSee('Peserta Belum Mengisi');

    $table->resetTableFilters()
        ->filterTable('attendance_status', 'belum hadir')
        ->assertSeeText('Peserta Belum Mengisi')
        ->assertDontSee('Peserta Sudah Mengisi');
});

test('issue table filters by issue status and handler', function (): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
    ]);
    $form = SurveyForm::query()->create([
        'code' => 'issue-filter-test-form',
        'name' => 'Form Filter Kendala',
        'audience' => 'peserta',
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::query()->create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
    ]);

    $reportedSubmission = SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'peserta',
        'respondent_name' => 'Peserta dengan kendala',
        'identity_number' => '317400000041',
        'status' => 'submitted',
    ]);
    $clearSubmission = SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'peserta',
        'respondent_name' => 'Peserta tanpa kendala',
        'status' => 'submitted',
    ]);

    SurveySubmissionIssue::query()->create([
        'survey_submission_id' => $reportedSubmission->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'peserta',
        'has_issue' => true,
        'issue_handler_name' => 'Tim Teknis',
        'issue_description' => 'Kendala jaringan saat ujian berlangsung.',
        'reported_at' => now(),
    ]);
    SurveySubmissionIssue::query()->create([
        'survey_submission_id' => $clearSubmission->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'peserta',
        'has_issue' => false,
        'issue_description' => 'Tidak ada kendala.',
        'reported_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(IssuesRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->filterTable('has_issue', '1')
        ->filterTable('issue_handler_name', 'Tim Teknis')
        ->assertSeeText('Peserta dengan kendala')
        ->assertSeeText('NIK/NIP: ********0041')
        ->assertDontSee('317400000041')
        ->assertDontSee('Peserta tanpa kendala');

    $superAdmin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
    ], 'super_admin');

    Livewire::actingAs($superAdmin)
        ->test(IssuesRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertSeeText('NIK/NIP: 317400000041');
});

test('only admins and super admins with permission can create session members', function (): void {
    $admin = createParticipantTestAdmin(['Create:AssessmentSession'], 'admin');
    $superAdmin = createParticipantTestAdmin(['Create:AssessmentSession'], 'super_admin');
    $pimpinan = createParticipantTestAdmin([
        'Create:AssessmentSession',
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
    ], 'pimpinan');

    expect(Gate::forUser($admin)->allows('create', AssessmentSessionMember::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('create', AssessmentSessionMember::class))->toBeTrue()
        ->and(Gate::forUser($pimpinan)->allows('create', AssessmentSessionMember::class))->toBeFalse();

    $session = createParticipantTestSession();

    Livewire::actingAs($pimpinan)
        ->test(PesertaRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => EditAssessmentSession::class,
        ])
        ->assertOk()
        ->assertTableActionHidden('create');
});

test('saving an assessment session preserves manually added staff without accounts', function (): void {
    $session = createParticipantTestSession();
    $session->update(['delivery_mode' => 'ujian_daerah']);
    Role::findOrCreate('pengawas', 'web');
    Role::findOrCreate('pelaksana', 'web');
    $session->sessionMembers()->createMany([
        ['full_name' => 'Pengawas Manual', 'role' => 'pengawas'],
        ['full_name' => 'Penyelenggara Manual', 'role' => 'pelaksana'],
    ]);
    $admin = createParticipantTestAdmin([
        'ViewAny:AssessmentSession',
        'View:AssessmentSession',
        'Update:AssessmentSession',
    ]);
    $linkedUser = User::query()->create([
        'name' => 'Pengawas Terkait',
        'email' => 'pengawas-terkait@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $session->sessionMembers()->create([
        'user_id' => $linkedUser->id,
        'full_name' => 'Pengawas Terkait',
        'role' => 'pengawas',
        'assigned_by' => $admin->id,
        'identity_number' => '317400000012',
    ]);

    Livewire::actingAs($admin)
        ->test(EditAssessmentSession::class, ['record' => $session->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($session->sessionMembers()->whereNull('user_id')->count())->toBe(2)
        ->and($session->sessionMembers()->where('role', 'pengawas')->value('full_name'))->toBe('Pengawas Manual')
        ->and($session->sessionMembers()->where('role', 'pelaksana')->value('full_name'))->toBe('Penyelenggara Manual')
        ->and($session->sessionMembers()->where('user_id', $linkedUser->id)->value('identity_number'))->toBe('317400000012');
});

test('manually added proctors appear as questionnaire proctor options', function (): void {
    $session = createParticipantTestSession();
    $session->sessionMembers()->create([
        'full_name' => 'Pengawas Manual',
        'role' => 'pengawas',
    ]);

    expect($session->availableProctorOptions())->toContain('Pengawas Manual');
});

test('global participant menu lists participants without accounts and excludes other session roles', function (): void {
    $session = createParticipantTestSession();
    $admin = createParticipantTestAdmin(['ViewAny:AssessmentSession']);

    $participant = AssessmentSessionMember::query()->create([
        'assessment_session_id' => $session->id,
        'full_name' => 'Peserta Terdaftar',
        'role' => 'peserta',
    ]);
    $staffMember = AssessmentSessionMember::query()->create([
        'assessment_session_id' => $session->id,
        'full_name' => 'Pengawas Ujian',
        'role' => 'pengawas',
    ]);

    Livewire::actingAs($admin)
        ->test(ListAssessmentSessionMembers::class)
        ->assertCanSeeTableRecords([$participant])
        ->assertCanNotSeeTableRecords([$staffMember]);
});

test('participant submissions sync into the roster without creating duplicates', function (): void {
    $session = createParticipantTestSession();
    $form = SurveyForm::query()->create([
        'code' => 'participant-test-form',
        'name' => 'Form Tes Peserta',
        'audience' => 'peserta',
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::query()->create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
    ]);
    $session->participantMembers()->create([
        'full_name' => 'Peserta Respons',
        'email' => 'responden@example.test',
        'identity_number' => '317400000002',
        'attendance_status' => 'terdaftar',
    ]);

    SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'peserta',
        'respondent_name' => 'Peserta Respons',
        'respondent_email' => 'RESPONDEN@example.test',
        'identity_number' => '317400000002',
        'status' => 'submitted',
    ]);
    SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'peserta',
        'respondent_name' => 'Peserta Respons',
        'respondent_email' => 'responden@example.test',
        'identity_number' => '317400000002',
        'status' => 'submitted',
    ]);

    $members = $session->participantMembers()->get();

    expect($members)->toHaveCount(1)
        ->and($members->first()->attendance_status)->toBe('hadir');
});

test('only participants managed in this application can be selected in the participant list', function (): void {
    $session = createParticipantTestSession();
    $members = collect(['Manual' => null, 'Dari Metabase' => '12345', 'Dari BAP' => 'bap:andi'])
        ->map(fn (?string $externalId, string $name): AssessmentSessionMember => AssessmentSessionMember::query()->create([
            'assessment_session_id' => $session->id, 'full_name' => $name, 'external_id' => $externalId, 'role' => 'peserta',
        ]));
    $selectableIds = $members->reject(fn (AssessmentSessionMember $member): bool => $member->isManagedByMetabase())->pluck('id')->map(strval(...))->values()->all();

    $page = Livewire::actingAs(createParticipantTestAdmin(['ViewAny:AssessmentSessionMember']))->test(ListAssessmentSessionMembers::class)->assertOk();

    expect($page->instance()->getAllSelectableTableRecordsCount())->toBe(2)
        ->and($page->instance()->getAllSelectableTableRecordKeys())->toEqualCanonicalizing($selectableIds);
});
