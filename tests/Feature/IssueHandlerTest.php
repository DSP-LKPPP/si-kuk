<?php

declare(strict_types=1);

use App\Filament\Resources\IssueHandlers\IssueHandlerResource;
use App\Filament\Resources\IssueHandlers\Pages\ManageIssueHandlers;
use App\Models\AssessmentSession;
use App\Models\IssueHandler;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
use App\Models\User;
use App\Services\SurveySubmissionService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana', 'super_admin'] as $role) {
        Role::findOrCreate($role, 'web');
    }
});

function handlerSession(array $overrides = []): AssessmentSession
{
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);

    return AssessmentSession::create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => 'Ujian Daring Tes',
        'delivery_mode' => 'online',
        'status' => 'open',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(4),
        ...$overrides,
    ]);
}

function handlerUser(string $name, string $role): User
{
    $user = User::create([
        'name' => $name,
        'email' => str($name)->slug().'@example.test',
        'password' => 'Password123!',
        'account_status' => 'approved',
    ]);
    $user->forceFill(['terms_accepted_at' => now()])->save();
    $user->assignRole($role);

    return $user;
}

function reportIssue(AssessmentSession $session, array $input, string $participant = 'Peserta Tes'): SurveySubmission
{
    $user = handlerUser($participant, 'peserta');
    $session->sessionMembers()->create(['user_id' => $user->id, 'full_name' => $user->name, 'email' => $user->email, 'role' => 'peserta']);

    $service = app(SurveySubmissionService::class);
    $version = $service->resolveOrCreateFormVersion($session, 'peserta');
    $version->sections()->each(fn ($section) => $section->questions()->update(['is_required' => false]));

    $request = Request::create('/', 'POST', [
        'respondent_name' => $user->name,
        'institution' => 'Instansi Tes',
        'has_issue' => '1',
        'issue_description' => 'Koneksi terputus.',
        ...$input,
    ]);
    $request->setUserResolver(fn (): User => $user);

    return $service->validateAndSubmit($request, $session, $version->fresh(), $user, 'peserta');
}

function handlerIssue(string $handler, ?AssessmentSession $session = null): SurveySubmissionIssue
{
    $session ??= handlerSession();
    $version = app(SurveySubmissionService::class)->resolveOrCreateFormVersion($session, 'peserta');
    $submission = SurveySubmission::create([
        'assessment_session_id' => $session->id,
        'survey_form_id' => $version->survey_form_id,
        'survey_form_version_id' => $version->id,
        'respondent_type' => 'peserta',
        'status' => 'submitted',
    ]);

    return SurveySubmissionIssue::create([
        'assessment_session_id' => $session->id,
        'survey_submission_id' => $submission->id,
        'respondent_type' => 'peserta',
        'has_issue' => true,
        'issue_handler_name' => $handler,
        'issue_description' => 'Koneksi terputus.',
    ]);
}

function handlerAdmin(): User
{
    $admin = handlerUser('Admin Tes', 'super_admin');
    $admin->givePermissionTo(array_map(
        fn (string $name): Permission => Permission::findOrCreate($name, 'web'),
        ['ViewAny:AssessmentSession', 'View:AssessmentSession', 'Update:AssessmentSession'],
    ));

    return $admin;
}

test('a typed handler is recorded once regardless of spacing and case, and stays private until an admin enables it', function (): void {
    $session = handlerSession();

    $first = reportIssue($session, ['issue_handler_name' => '__other__', 'issue_handler_other' => 'Budi  Santoso'], 'Peserta Satu');
    $second = reportIssue($session, ['issue_handler_name' => '__other__', 'issue_handler_other' => ' budi santoso '], 'Peserta Dua');

    $handler = IssueHandler::query()->sole();
    expect($handler->name)->toBe('Budi Santoso')
        ->and($handler->user_id)->toBeNull()
        ->and($first->issue->issue_handler_id)->toBe($handler->id)
        ->and($second->issue->issue_handler_name)->toBe('Budi Santoso')
        ->and($session->availableIssueHandlerOptions())->toBe([]);

    $handler->update(['is_selectable' => true]);
    expect($session->availableIssueHandlerOptions())->toBe(['Budi Santoso']);
});

test('choosing an assigned proctor links the handler to that account', function (): void {
    $session = handlerSession();
    $proctor = handlerUser('Pengawas Rina', 'pengawas');
    $session->sessionMembers()->create(['user_id' => $proctor->id, 'full_name' => $proctor->name, 'role' => 'pengawas']);

    reportIssue($session, ['issue_handler_name' => 'Pengawas Rina']);

    expect(IssueHandler::query()->sole()->user_id)->toBe($proctor->id);
});

test('an unknown handler is accepted without recording a name', function (): void {
    $submission = reportIssue(handlerSession(), ['issue_handler_name' => '__unknown__']);

    expect($submission->issue->issue_handler_name)->toBeNull()
        ->and(IssueHandler::query()->count())->toBe(0);
});

test('an online issue needs a valid handler choice', function (array $input, string $field): void {
    try {
        reportIssue(handlerSession(), $input);
        $this->fail('Validasi seharusnya gagal.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field);
    }

    expect(SurveySubmissionIssue::query()->count())->toBe(0);
})->with([
    'tidak memilih' => [[], 'issue_handler_name'],
    'nama di luar daftar' => [['issue_handler_name' => 'Orang Asing'], 'issue_handler_name'],
    'lainnya tanpa nama' => [['issue_handler_name' => '__other__'], 'issue_handler_other'],
    'lainnya hanya tanda baca' => [['issue_handler_name' => '__other__', 'issue_handler_other' => '--'], 'issue_handler_other'],
]);

test('the questionnaire offers assigned proctors, other, and unknown instead of a dead dropdown', function (): void {
    $session = handlerSession();
    $session->sessionMembers()->create(['full_name' => 'Pengawas Rina', 'role' => 'pengawas']);
    $user = handlerUser('Peserta Tes', 'peserta');
    $session->sessionMembers()->create(['user_id' => $user->id, 'full_name' => $user->name, 'email' => $user->email, 'role' => 'peserta']);

    $this->actingAs($user)->get(route('portal.program.open', $session))->assertOk()
        ->assertSee('Pengawas yang bertugas')
        ->assertSee('Lainnya, saya tulis namanya')
        ->assertSee('Belum ditangani / tidak tahu namanya')
        ->assertDontSee('diatur oleh Pengelola');
});

test('an admin links a handler to an account and the old name is still recognised', function (): void {
    $issue = handlerIssue('Pak Budi');
    $handler = $issue->handler;
    $account = handlerUser('Budi Santoso', 'pengawas');

    Livewire::actingAs(handlerAdmin())->test(ManageIssueHandlers::class)
        ->assertCanSeeTableRecords([$handler])
        ->callAction(TestAction::make('linkAccount')->table($handler), ['user_id' => $account->id])
        ->assertHasNoActionErrors();

    expect($handler->fresh())->user_id->toBe($account->id)->name->toBe('Budi Santoso')
        ->and($issue->fresh()->issue_handler_name)->toBe('Budi Santoso')
        ->and(IssueHandler::resolve('pak budi')->id)->toBe($handler->id);
});

test('merging moves the issues and keeps the merged name recognised', function (): void {
    $issue = handlerIssue('Budi S.');
    $duplicate = $issue->handler;
    $target = IssueHandler::factory()->create(['name' => 'Budi Santoso']);

    Livewire::actingAs(handlerAdmin())->test(ManageIssueHandlers::class)
        ->callAction(TestAction::make('merge')->table($duplicate), ['target_id' => $target->id])
        ->assertHasNoActionErrors();

    expect(IssueHandler::query()->sole()->id)->toBe($target->id)
        ->and($issue->fresh())->issue_handler_id->toBe($target->id)->issue_handler_name->toBe('Budi Santoso')
        ->and(IssueHandler::resolve('BUDI S.')->id)->toBe($target->id);
});

test('handlers with history cannot be deleted and outsiders cannot open the menu', function (): void {
    $used = handlerIssue('Tim Helpdesk')->handler;
    $unused = IssueHandler::factory()->create();

    $this->actingAs(handlerAdmin());
    expect(IssueHandlerResource::canDelete($used))->toBeFalse()
        ->and(IssueHandlerResource::canDelete($unused))->toBeTrue();

    $this->actingAs(handlerUser('Peserta Lain', 'peserta'));
    expect(IssueHandlerResource::canViewAny())->toBeFalse()
        ->and(IssueHandlerResource::canEdit($unused))->toBeFalse();
});
