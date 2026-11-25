<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessionMembers\Pages\ListAssessmentSessionMembers;
use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\AssessmentSessions\RelationManagers\ParticipantsRelationManager;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveySubmission;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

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

function createParticipantTestAdmin(array $permissions): User
{
    $admin = User::query()->create([
        'name' => 'Administrator Tes',
        'email' => 'admin-participant-test@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);

    foreach ($permissions as $permissionName) {
        $admin->givePermissionTo(Permission::query()->create([
            'name' => $permissionName,
            'guard_name' => 'web',
        ]));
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
        ->test(ParticipantsRelationManager::class, [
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
