<?php

declare(strict_types=1);

use App\Filament\Pages\QuestionnaireReport;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAnswer;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\SurveyReportAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function reportTabUser(string $role = 'admin'): User
{
    $user = User::create(['name' => 'Pengguna Laporan', 'email' => 'laporan@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

function reportTabSession(string $levelCode, ?string $examScheme = null): AssessmentSession
{
    return AssessmentSession::create([
        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', $levelCode)->value('id'),
        'name' => 'Jadwal '.$levelCode.' '.$examScheme, 'delivery_mode' => 'tuk_mandiri', 'status' => 'open',
        'exam_scheme' => $examScheme, 'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);
}

function reportTabSubmission(AssessmentSession $session, string $audience, ?SurveyCluster $cluster = null, array $attributes = []): SurveySubmission
{
    $form = SurveyForm::firstOrCreate(['code' => 'TAB-'.$audience], ['name' => 'Template '.$audience, 'audience' => $audience, 'is_active' => true]);
    $version = SurveyFormVersion::firstOrCreate(['survey_form_id' => $form->id, 'version' => 1], ['status' => 'published']);
    $section = SurveySection::firstOrCreate(['survey_form_version_id' => $version->id, 'code' => 'S1'], ['title' => 'Bagian Satu', 'sort_order' => 1]);
    $question = SurveyQuestion::firstOrCreate(['survey_section_id' => $section->id, 'code' => 'Q1'], [
        'survey_cluster_id' => $cluster?->id, 'type' => 'linear_scale', 'label' => 'Ruang ujian nyaman', 'is_required' => true,
        'is_active' => true, 'sort_order' => 1, 'config' => ['scale_min' => 1, 'scale_max' => 4],
    ]);
    $submission = SurveySubmission::create([
        'survey_form_version_id' => $version->id, 'assessment_session_id' => $session->id, 'respondent_type' => $audience,
        'respondent_name' => 'Responden', 'status' => 'submitted', 'submitted_at' => now(), ...$attributes,
    ]);
    SurveyAnswer::create(['survey_submission_id' => $submission->id, 'survey_question_id' => $question->id, 'value_number' => 3]);

    return $submission;
}

test('tabs follow the active question clusters and count the responses of each level', function (): void {
    reportTabSubmission(reportTabSession('non_level_1'), 'asesor');
    SurveyClusterScheme::query()->where('code', 'non_level_1_pengawas')->update(['is_active' => false]);
    SurveyClusterScheme::factory()->create([
        'audience' => 'tim_layanan',
        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', 'level_1')->value('id'),
    ]);

    $this->actingAs(reportTabUser());

    expect(QuestionnaireReport::reportTabs())->toBe([
        'level_1' => ['label' => 'Level 1', 'audiences' => ['peserta' => 0, 'pengawas' => 0, 'pelaksana' => 0, 'tim_layanan' => 0]],
        'non_level_1' => ['label' => 'Non Level 1', 'audiences' => ['peserta' => 0, 'pelaksana' => 0, 'asesor' => 1, 'tim_layanan' => 0]],
    ]);
});

test('the report opens the first tab that has responses and never mixes levels', function (): void {
    reportTabSubmission(reportTabSession('non_level_1'), 'pengawas');
    reportTabSubmission(reportTabSession('level_1'), 'pelaksana');
    $admin = reportTabUser();

    Livewire::actingAs($admin)->test(QuestionnaireReport::class)
        ->assertSet('reportLevel', 'level_1')
        ->assertSet('reportAudience', 'pelaksana')
        ->assertViewHas('report', fn (array $report): bool => $report['kpis']['responses'] === 1);

    Livewire::actingAs($admin)
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pengawas'])
        ->test(QuestionnaireReport::class)
        ->assertSee('Belum ada respons Pengawas Level 1');
});

test('users limited to a level only see and open the tabs of that level', function (): void {
    reportTabSubmission(reportTabSession('level_1'), 'peserta');
    $user = reportTabUser('pimpinan');
    $user->questionnaireLevels()->attach(QuestionnaireLevel::query()->where('code', 'non_level_1')->value('id'));

    Livewire::actingAs($user)
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'peserta'])
        ->test(QuestionnaireReport::class)
        ->assertSet('reportLevel', 'non_level_1')
        ->assertViewHas('reportTabs', fn (array $tabs): bool => array_keys($tabs) === ['non_level_1'])
        ->assertViewHas('report', fn (array $report): bool => $report['kpis']['responses'] === 0);
});

test('the report uses the clusters chosen by the template', function (?string $levelCode): void {
    $scheme = SurveyClusterScheme::factory()->create([
        'audience' => 'peserta',
        'questionnaire_level_id' => $levelCode === null ? null : QuestionnaireLevel::query()->where('code', $levelCode)->value('id'),
    ]);
    $cluster = SurveyCluster::factory()->create(['survey_cluster_scheme_id' => $scheme->id, 'name' => 'Kenyamanan']);
    reportTabSubmission(reportTabSession('level_1'), 'peserta', $cluster);

    $analytics = new SurveyReportAnalytics('peserta', ['mode' => 'all', 'level_code' => 'level_1', 'from' => null, 'to' => null]);
    $report = $analytics->build();

    expect($report['section_cluster_scheme'])->toBe($scheme->code)
        ->and(array_column($report['sections'], 'index', 'title'))->toBe(['Kenyamanan' => 75.0])
        ->and($analytics->clusterSummary()['scheme_code'])->toBe($scheme->code);
})->with(['second cluster group of the level' => ['level_1'], 'cluster group for every questionnaire' => [null]]);

test('the scheme filter uses the respondent answer first and the schedule when it is empty', function (): void {
    $session = reportTabSession('non_level_1', 'SK12');
    reportTabSubmission($session, 'peserta');
    reportTabSubmission($session, 'peserta', null, ['metadata' => ['execution_type' => 'PPK Tipe B']]);

    $analytics = fn (array $skema): SurveyReportAnalytics => new SurveyReportAnalytics('peserta', [
        'mode' => 'all', 'level_code' => 'non_level_1', 'skema' => $skema, 'from' => null, 'to' => null,
    ]);

    expect($analytics([])->skemaOptions())->toBe(['PPK Tipe B', 'PPK Tipe C'])
        ->and($analytics(['PPK Tipe C'])->build()['kpis']['responses'])->toBe(1)
        ->and($analytics(['PPK Tipe B'])->build()['kpis']['responses'])->toBe(1)
        ->and($analytics(['PPK Tipe B', 'PPK Tipe C'])->build()['kpis']['responses'])->toBe(2);
});

test('old report addresses open the matching tab with their filters', function (string $path, string $level, string $audience): void {
    $this->actingAs(reportTabUser())
        ->get("/admin/{$path}?period=year&year=2026")
        ->assertRedirect(QuestionnaireReport::getUrl(['period' => 'year', 'year' => '2026', 'kuesioner' => $level, 'pengisi' => $audience]));
})->with([
    ['participant-survey-report', 'level_1', 'peserta'],
    ['service-team-survey-report', 'non_level_1', 'tim_layanan'],
]);

test('the menu decides the report access without counting the submissions', function (): void {
    $this->actingAs(reportTabUser());
    DB::enableQueryLog();

    expect(QuestionnaireReport::canAccess())->toBeTrue()
        ->and(collect(DB::getQueryLog())->pluck('query')->filter(fn (string $query): bool => str_contains($query, 'survey_submissions')))->toBeEmpty();
});

test('the report stays accessible without active clusters as long as there are responses', function (): void {
    SurveyClusterScheme::query()->update(['is_active' => false]);
    $this->actingAs(reportTabUser());
    expect(QuestionnaireReport::canAccess())->toBeFalse();

    reportTabSubmission(reportTabSession('level_1'), 'peserta');

    expect(QuestionnaireReport::canAccess())->toBeTrue();
});
