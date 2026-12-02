<?php

declare(strict_types=1);

use App\Filament\Resources\QuestionnaireRespondents\Pages\ListQuestionnaireRespondents;
use App\Filament\Resources\QuestionnaireRespondents\QuestionnaireRespondentResource;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveySubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function createQuestionnaireRespondentDirectorySession(
    QuestionnaireType $type,
    QuestionnaireLevel $level,
    string $name,
): AssessmentSession {
    return AssessmentSession::query()->create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => $name,
        'delivery_mode' => 'ujian_daerah',
        'status' => 'open',
    ]);
}

function createQuestionnaireRespondentDirectorySubmission(
    AssessmentSession $session,
    string $respondentType,
    string $name,
    ?User $user = null,
    ?string $email = null,
    string $status = 'submitted',
): SurveySubmission {
    $form = SurveyForm::query()->create([
        'assessment_session_id' => $session->id,
        'code' => 'directory-'.$session->id.'-'.$respondentType.'-'.Str::slug($name),
        'name' => 'Form '.$name,
        'audience' => $respondentType,
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::query()->create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
        'published_at' => now(),
    ]);

    return SurveySubmission::query()->create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'user_id' => $user?->id,
        'respondent_type' => $respondentType,
        'respondent_name' => $name,
        'respondent_email' => $email,
        'status' => $status,
        'submitted_at' => now(),
    ]);
}

test('respondent tabs group submissions and show the respondent session history', function (): void {
    $type = QuestionnaireType::query()->create([
        'code' => 'respondent-directory-type',
        'name' => 'Tipe Direktori',
        'is_active' => true,
    ]);
    $level = QuestionnaireLevel::query()->create([
        'code' => 'respondent-directory-level',
        'name' => 'Level Direktori',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $admin = User::query()->create([
        'name' => 'Admin Direktori',
        'email' => 'directory-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:SurveySubmission',
        'guard_name' => 'web',
    ]));

    $participant = User::query()->create([
        'name' => 'Peserta Direktori',
        'email' => 'participant-directory@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $proctor = User::query()->create([
        'name' => 'Pengawas Direktori',
        'email' => 'proctor-directory@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);

    $participantSession = createQuestionnaireRespondentDirectorySession($type, $level, 'Sesi Peserta');
    $proctorSessionOne = createQuestionnaireRespondentDirectorySession($type, $level, 'Sesi Pengawas Satu');
    $proctorSessionTwo = createQuestionnaireRespondentDirectorySession($type, $level, 'Sesi Pengawas Dua');
    $organizerSession = createQuestionnaireRespondentDirectorySession($type, $level, 'Sesi Penyelenggara');

    $participantSubmission = createQuestionnaireRespondentDirectorySubmission(
        $participantSession,
        'peserta',
        'Peserta Direktori',
        $participant,
        $participant->email,
    );
    $proctorSubmission = createQuestionnaireRespondentDirectorySubmission(
        $proctorSessionOne,
        'pengawas',
        'Pengawas Direktori',
        $proctor,
        $proctor->email,
    );
    createQuestionnaireRespondentDirectorySubmission(
        $proctorSessionTwo,
        'pengawas',
        'Pengawas Direktori',
        $proctor,
        $proctor->email,
    );
    $organizerSubmission = createQuestionnaireRespondentDirectorySubmission(
        $organizerSession,
        'pelaksana',
        'Penyelenggara Direktori',
        email: 'organizer-directory@example.test',
    );
    $draftSubmission = createQuestionnaireRespondentDirectorySubmission(
        $proctorSessionOne,
        'pengawas',
        'Draf Pengawas',
        status: 'draft',
    );

    $participantPage = Livewire::actingAs($admin)->test(ListQuestionnaireRespondents::class);

    $participantPage
        ->assertOk()
        ->assertSeeText('Pengisi Kuesioner · Peserta')
        ->assertSeeText($participant->email)
        ->assertCanSeeTableRecords([$participantSubmission])
        ->assertCanNotSeeTableRecords([$proctorSubmission, $organizerSubmission]);

    expect([
        'peserta' => $participantPage->instance()->getTabs()['peserta']->getBadge(),
        'pengawas' => $participantPage->instance()->getTabs()['pengawas']->getBadge(),
        'penyelenggara' => $participantPage->instance()->getTabs()['penyelenggara']->getBadge(),
    ])->toBe([
        'peserta' => '1',
        'pengawas' => '1',
        'penyelenggara' => '1',
    ]);

    $proctorPage = Livewire::actingAs($admin)
        ->withQueryParams(['tab' => 'pengawas'])
        ->test(ListQuestionnaireRespondents::class)
        ->assertOk()
        ->assertSet('activeTab', 'pengawas');
    expect($proctorPage->instance()->getTableRecords()->first()->sessions_count)->toBe(2);

    $proctorPage
        ->assertCanSeeTableRecords([$proctorSubmission])
        ->assertCanNotSeeTableRecords([$participantSubmission, $organizerSubmission, $draftSubmission])
        ->mountTableAction('history', (string) $proctorSubmission->id)
        ->assertTableActionMounted([
            'name' => 'history',
            'context' => ['recordKey' => (string) $proctorSubmission->id],
        ]);

    $historyModal = $proctorPage->getMountedActionModalHtml();

    expect($historyModal)->toContain('Sesi Pengawas Satu')
        ->toContain('Sesi Pengawas Dua');

    Livewire::actingAs($admin)
        ->withQueryParams(['tab' => 'penyelenggara'])
        ->test(ListQuestionnaireRespondents::class)
        ->assertOk()
        ->assertSet('activeTab', 'penyelenggara')
        ->assertCanSeeTableRecords([$organizerSubmission])
        ->assertCanNotSeeTableRecords([$participantSubmission, $proctorSubmission]);
});

test('respondent grouping normalizes email identities before aggregating sessions', function (): void {
    $type = QuestionnaireType::query()->create([
        'code' => 'respondent-identity-type',
        'name' => 'Tipe Identitas',
        'is_active' => true,
    ]);
    $level = QuestionnaireLevel::query()->create([
        'code' => 'respondent-identity-level',
        'name' => 'Level Identitas',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $firstSession = createQuestionnaireRespondentDirectorySession($type, $level, 'Sesi Identitas Satu');
    $secondSession = createQuestionnaireRespondentDirectorySession($type, $level, 'Sesi Identitas Dua');

    createQuestionnaireRespondentDirectorySubmission(
        $firstSession,
        'pengawas',
        'Pengawas Identitas',
        email: 'Pengawas@example.test',
    );
    createQuestionnaireRespondentDirectorySubmission(
        $secondSession,
        'pengawas',
        'Pengawas Identitas',
        email: 'pengawas@example.test',
    );

    $respondents = QuestionnaireRespondentResource::getEloquentQuery()
        ->where('survey_submissions.respondent_type', 'pengawas')
        ->get();

    expect($respondents)->toHaveCount(1)
        ->and($respondents->first()->sessions_count)->toBe(2);
});

test('respondent list filters by inclusive latest submission date range', function (): void {
    $type = QuestionnaireType::query()->create([
        'code' => 'respondent-date-range-type',
        'name' => 'Tipe Rentang Tanggal',
        'is_active' => true,
    ]);
    $level = QuestionnaireLevel::query()->create([
        'code' => 'respondent-date-range-level',
        'name' => 'Level Rentang Tanggal',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $session = createQuestionnaireRespondentDirectorySession($type, $level, 'Sesi Rentang Tanggal');

    $admin = User::query()->create([
        'name' => 'Admin Rentang Tanggal',
        'email' => 'date-range-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:SurveySubmission',
        'guard_name' => 'web',
    ]));

    $beforeRange = createQuestionnaireRespondentDirectorySubmission(
        $session,
        'peserta',
        'Peserta Sebelum Rentang',
        email: 'before-range@example.test',
    );
    $startOfRange = createQuestionnaireRespondentDirectorySubmission(
        $session,
        'peserta',
        'Peserta Awal Rentang',
        email: 'start-range@example.test',
    );
    $endOfRange = createQuestionnaireRespondentDirectorySubmission(
        $session,
        'peserta',
        'Peserta Akhir Rentang',
        email: 'end-range@example.test',
    );
    $afterRange = createQuestionnaireRespondentDirectorySubmission(
        $session,
        'peserta',
        'Peserta Setelah Rentang',
        email: 'after-range@example.test',
    );

    $beforeRange->update(['submitted_at' => '2026-11-01 23:59:59']);
    $startOfRange->update(['submitted_at' => '2026-11-02 00:00:00']);
    $endOfRange->update(['submitted_at' => '2026-11-03 23:59:59']);
    $afterRange->update(['submitted_at' => '2026-11-04 00:00:00']);

    Livewire::actingAs($admin)
        ->test(ListQuestionnaireRespondents::class)
        ->filterTable('latest_submission_date', [
            'from' => '2026-11-02',
            'until' => '2026-11-03',
        ])
        ->assertSeeText('Pengisi Kuesioner · Peserta · Hasil Filter')
        ->assertCanSeeTableRecords([$startOfRange, $endOfRange])
        ->assertCanNotSeeTableRecords([$beforeRange, $afterRange]);
});
