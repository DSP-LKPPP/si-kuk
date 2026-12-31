<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessionReports\AssessmentSessionReportResource;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\AssessmentSessions\Pages\ListAssessmentSessions;
use App\Filament\Resources\AssessmentSessions\Pages\ViewAssessmentSession;
use App\Filament\Resources\QuestionnaireRespondents\QuestionnaireRespondentResource;
use App\Models\AssessmentSession;
use App\Models\SurveyForm;
use App\Services\SurveyFormBuilder;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->forceFill(['terms_accepted_at' => now()])->save();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($admin);
    $this->session = AssessmentSession::query()->create([
        'name' => 'Ujian Contoh', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open', 'registered_participants' => 2,
        'starts_at' => '2026-12-19 08:00:00', 'ends_at' => '2026-12-19 11:00:00',
    ]);
    foreach (['Budi Mengisi' => 'peserta', 'Sari Belum' => 'peserta', 'Putri Pengawas' => 'pengawas'] as $name => $role) {
        $this->session->sessionMembers()->create(['full_name' => $name, 'identity_number' => md5($name), 'role' => $role]);
    }
});

function fillQuestionnaire(AssessmentSession $session, string $name, string $type): void
{
    $form = SurveyForm::query()->create(['code' => $name, 'name' => $name, 'audience' => $type, 'is_active' => true]);
    SurveyFormBuilder::saveSections($form, [['title' => 'Umum', 'questions' => [['label' => 'Bagaimana ujiannya?', 'type' => 'text']]]]);
    $session->submissions()->create([
        'survey_form_version_id' => $form->versions()->sole()->id, 'respondent_type' => $type, 'respondent_name' => $name,
        'identity_number' => md5($name), 'status' => 'submitted', 'submitted_at' => now(),
    ]);
}

function responsesUrlOf(AssessmentSession $session, string $of): string
{
    return AssessmentSessionResource::getUrl('view', ['record' => $session, 'kuesioner' => $of]);
}

it('leaves the report and respondent lists out of the menu', function (): void {
    expect(AssessmentSessionReportResource::shouldRegisterNavigation())->toBeFalse()
        ->and(QuestionnaireRespondentResource::shouldRegisterNavigation())->toBeFalse()
        ->and(AssessmentSessionResource::shouldRegisterNavigation())->toBeTrue();
});

it('opens the report from the exam list and keeps its results there', function (): void {
    $this->session->report()->create(['external_id' => '1', 'attended' => 2, 'passed' => 1, 'highest_score' => 88, 'lowest_score' => 40]);
    $without = AssessmentSession::query()->create(['name' => 'Tanpa BAP', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open']);

    Livewire::test(ListAssessmentSessions::class)
        ->assertTableActionEnabled('document', $this->session)
        ->assertTableActionDisabled('document', $without)
        ->assertTableColumnStateSet('passed', '1 / 50%', $this->session)
        ->assertTableColumnStateSet('failed', '1 / 50%', $this->session)
        ->assertTableColumnStateSet('scores', '88 / 40', $this->session)
        ->assertTableColumnStateSet('scores', null, $without);
});

it('leads from the exam list to the people who filled the questionnaire', function (): void {
    Livewire::test(ListAssessmentSessions::class)->assertTableActionDisabled('responses', $this->session);
    fillQuestionnaire($this->session, 'Budi Mengisi', 'peserta');

    Livewire::test(ListAssessmentSessions::class)
        ->assertTableActionEnabled('responses', $this->session)
        ->assertTableActionHasUrl('responses', responsesUrlOf($this->session, 'semua'), $this->session)
        ->assertSeeHtml(responsesUrlOf($this->session, 'peserta'))
        ->assertDontSeeHtml(responsesUrlOf($this->session, 'pengawas'));
});

it('shows only those people first, and everyone on the plain detail page', function (): void {
    fillQuestionnaire($this->session, 'Budi Mengisi', 'peserta');
    fillQuestionnaire($this->session, 'Putri Pengawas', 'pengawas');

    Livewire::withoutLazyLoading()->withQueryParams(['kuesioner' => 'pengawas'])->test(ViewAssessmentSession::class, ['record' => $this->session->id])
        ->assertSet('responsesOf', 'pengawas')
        ->assertSeeInOrder(['Putri Pengawas', 'Budi Mengisi', 'Data Kegiatan'])
        ->assertDontSee('Sari Belum');
    Livewire::withoutLazyLoading()->withQueryParams([])->test(ViewAssessmentSession::class, ['record' => $this->session->id])
        ->assertSeeInOrder(['Data Kegiatan', 'Peserta 1 dari 2', 'Pengawas 1 dari 1', 'Budi Mengisi', 'Sari Belum'])
        ->assertActionHidden('show_everyone');
});

it('ignores an unknown questionnaire parameter', function (): void {
    Livewire::withQueryParams(['kuesioner' => 'apa-saja'])->test(ViewAssessmentSession::class, ['record' => $this->session->id])->assertSet('responsesOf', null);
});
