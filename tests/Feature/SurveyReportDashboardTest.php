<?php

declare(strict_types=1);

use App\Filament\Pages\OrganizerSurveyReport;
use App\Filament\Pages\ParticipantSurveyReport;
use App\Filament\Pages\SupervisorSurveyReport;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyAnswer;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
use App\Models\User;
use App\Services\SurveyReportAnalytics;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Rbnset\FilamentEncstudio\Support\PreferenceResolver;

uses(RefreshDatabase::class);

function seedReportDataFor(string $audience, AssessmentSession $session): void
{
    $form = SurveyForm::firstOrCreate(['code' => 'FRM-'.$audience], ['name' => 'Form '.$audience, 'audience' => $audience, 'is_active' => true]);
    $version = SurveyFormVersion::firstOrCreate(['survey_form_id' => $form->id, 'version' => 1], ['status' => 'published']);
    $section = SurveySection::firstOrCreate(['survey_form_version_id' => $version->id, 'code' => 'SEC-1'], ['title' => 'Kesiapan TUK', 'sort_order' => 1]);
    $scale = SurveyQuestion::firstOrCreate(['survey_section_id' => $section->id, 'code' => 'Q-1'], ['type' => 'linear_scale', 'label' => 'Sarana siap digunakan', 'is_required' => true, 'is_active' => true, 'sort_order' => 1, 'config' => ['scale_min' => 1, 'scale_max' => 4]]);
    $radio = SurveyQuestion::firstOrCreate(['survey_section_id' => $section->id, 'code' => 'Q-2'], ['type' => 'radio', 'label' => 'Ada indikasi kecurangan?', 'is_required' => true, 'is_active' => true, 'sort_order' => 2]);
    $yes = SurveyOption::firstOrCreate(['survey_question_id' => $radio->id, 'value' => 'ya'], ['label' => 'Ya', 'sort_order' => 1, 'is_active' => true]);
    $no = SurveyOption::firstOrCreate(['survey_question_id' => $radio->id, 'value' => 'tidak'], ['label' => 'Tidak', 'sort_order' => 2, 'is_active' => true]);

    foreach ([[4, $no, false], [2, $yes, true]] as $i => [$score, $option, $hasIssue]) {
        $submission = SurveySubmission::create([
            'survey_form_version_id' => $version->id,
            'assessment_session_id' => $session->id,
            'respondent_type' => $audience,
            'respondent_name' => 'Responden '.$i,
            'institution' => 'Dinas Kominfo',
            'execution_label' => 'BKD Provinsi',
            'age_group' => '21 - 30 Tahun',
            'status' => 'submitted',
            'completion_percentage' => 100,
            'submitted_at' => now(),
            'has_issue' => $hasIssue,
        ]);
        SurveyAnswer::create(['survey_submission_id' => $submission->id, 'survey_question_id' => $scale->id, 'value_number' => $score]);
        $answer = SurveyAnswer::create(['survey_submission_id' => $submission->id, 'survey_question_id' => $radio->id, 'value_text' => $option->label]);
        $answer->options()->attach($option->id);

        if ($hasIssue) {
            SurveySubmissionIssue::create(['survey_submission_id' => $submission->id, 'assessment_session_id' => $session->id, 'respondent_type' => $audience, 'has_issue' => true, 'issue_handler_name' => 'Tim Teknis', 'issue_description' => 'Komputer restart', 'reported_at' => now()]);
        }
    }
}

test('survey report analytics aggregates scale, choice, profile, and issue data per audience', function (): void {
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level->id,
        'name' => 'BKD Jabar', 'delivery_mode' => 'ujian_daerah', 'status' => 'open',
        'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
        'registered_participants' => 30, 'present_participants' => 28, 'is_attendance_matched' => true,
    ]);

    foreach (['peserta', 'pengawas', 'pelaksana'] as $audience) {
        seedReportDataFor($audience, $session);
    }

    $report = (new SurveyReportAnalytics('peserta', ['mode' => 'all', 'level' => 'all', 'program' => 'all', 'from' => null, 'to' => null]))->build();

    expect($report['kpis']['responses'])->toBe(2)
        ->and($report['kpis']['programs'])->toBe(1)
        ->and($report['kpis']['issues'])->toBe(1)
        ->and($report['kpis']['issue_rate'])->toBe(50.0)
        ->and($report['kpis']['index'])->toBe(66.7)
        ->and($report['breakdowns']['institution']['labels'])->toBe(['Dinas Kominfo'])
        ->and($report['breakdowns']['institution']['values'])->toBe([2])
        ->and($report['issue_handlers']['labels'])->toBe(['Tim Teknis'])
        ->and($report['attendance']['registered'])->toBe(30)
        ->and($report['attendance']['participant_responses'])->toBe(2)
        ->and($report['choice_stack']['series'])->not->toBeEmpty()
        ->and($report['scale_stack']['categories'])->toHaveCount(1)
        ->and($report['lowest_questions']['values'])->toBe([66.7]);
});

test('participant, supervisor, and organizer report pages render the highcharts dashboard', function (): void {
    Gate::before(fn (): bool => true);

    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level->id,
        'name' => 'BKD Jabar', 'delivery_mode' => 'ujian_daerah', 'status' => 'open',
        'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
    ]);
    foreach (['peserta', 'pengawas', 'pelaksana'] as $audience) {
        seedReportDataFor($audience, $session);
    }

    $admin = User::create(['name' => 'Admin', 'email' => 'admin.report@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);

    foreach ([
        [ParticipantSurveyReport::class, 'Hasil Kuesioner Peserta'],
        [SupervisorSurveyReport::class, 'Hasil Kuesioner Pengawas'],
        [OrganizerSurveyReport::class, 'Hasil Kuesioner Penyelenggara'],
    ] as [$page, $heading]) {
        Livewire::actingAs($admin)
            ->test($page)
            ->assertOk()
            ->assertSee($heading)
            ->assertSee('Kesiapan TUK')
            ->assertSee('DATA LAPORAN')
            ->assertSee('Grafik dan Tabel Data')
            ->assertSee('Unduh Data Laporan PDF')
            ->assertSee('data-report-download-period', false)
            ->assertSee('TW 1 · Jan–Mar')
            ->assertSee('TW 2 · Apr–Jun')
            ->assertSee('TW 3 · Jul–Sep')
            ->assertSee('TW 4 · Okt–Des')
            ->assertSee('Tahunan')
            ->assertSee('Tabel ${chartNumber}. Data grafik:', false)
            ->assertSee('Halaman ${pageNumber} dari ${totalPages}', false)
            ->assertSee('rp-trend', false)
            ->assertSee('data-report-fullscreen', false)
            ->assertSee('Rincian jawaban', false)
            ->assertSee('data-label="Subpertanyaan"', false)
            ->assertSee('highcharts-data-table', false)
            ->assertSee('formatCatLabel(this.value, 44, 20, this)', false)
            ->assertSee('allowOverlap: extraLabels.allowOverlap ?? true', false)
            ->assertSee('rootLayoutObserver', false)
            ->assertSee('tableCaption: tableCaption', false)
            ->assertSee("viewData:'Lihat data tabel'", false);
    }
});

test('old imported submissions appear by default and period filter uses the assessment date', function (): void {
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level->id,
        'name' => 'Pelaksana Lama', 'delivery_mode' => 'ujian_daerah', 'status' => 'closed',
        'starts_at' => now()->subYears(2), 'ends_at' => now()->subYears(2)->addDay(),
    ]);
    seedReportDataFor('pelaksana', $session);
    SurveySubmission::query()->update(['submitted_at' => now()->subYears(2), 'assessment_date' => '2026-07-26']);

    Gate::before(fn (): bool => true);
    $admin = User::create(['name' => 'Admin', 'email' => 'admin.old@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);

    Livewire::actingAs($admin)->test(OrganizerSurveyReport::class)
        ->assertSee('Kesiapan TUK')
        ->assertDontSee('Belum ada hasil untuk filter ini');

    $inRange = (new SurveyReportAnalytics('pelaksana', ['mode' => 'all', 'level' => 'all', 'program' => 'all', 'from' => Carbon::parse('2026-07-01'), 'to' => Carbon::parse('2026-07-31')]))->build();
    $outOfRange = (new SurveyReportAnalytics('pelaksana', ['mode' => 'all', 'level' => 'all', 'program' => 'all', 'from' => Carbon::parse('2026-08-01'), 'to' => null]))->build();

    expect($inRange['kpis']['responses'])->toBe(2)
        ->and($inRange['trend']['labels'])->not->toBeEmpty()
        ->and($outOfRange['kpis']['responses'])->toBe(0);
});

test('calendar quarter and year reports filter event dates and group trends by month', function (): void {
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $quarterOneSession = AssessmentSession::create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => 'Pelaksana Triwulan I',
        'delivery_mode' => 'ujian_daerah',
        'status' => 'closed',
        'starts_at' => now(),
        'ends_at' => now()->addDay(),
    ]);
    $quarterTwoSession = AssessmentSession::create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => 'Pelaksana Triwulan II',
        'delivery_mode' => 'ujian_daerah',
        'status' => 'closed',
        'starts_at' => now(),
        'ends_at' => now()->addDay(),
    ]);
    seedReportDataFor('pelaksana', $quarterOneSession);
    seedReportDataFor('pelaksana', $quarterTwoSession);
    SurveySubmission::query()->where('assessment_session_id', $quarterOneSession->id)->update([
        'assessment_date' => '2026-03-31',
        'submitted_at' => '2026-03-31 10:00:00',
    ]);
    SurveySubmission::query()->where('assessment_session_id', $quarterTwoSession->id)->update([
        'assessment_date' => '2026-04-01',
        'submitted_at' => '2026-04-01 10:00:00',
    ]);

    $quarterReport = (new SurveyReportAnalytics('pelaksana', [
        'mode' => 'all',
        'level' => 'all',
        'program' => 'all',
        'from' => Carbon::parse('2026-01-01'),
        'to' => Carbon::parse('2026-03-31'),
        'period' => 'quarter',
    ]))->build();
    $yearReport = (new SurveyReportAnalytics('pelaksana', [
        'mode' => 'all',
        'level' => 'all',
        'program' => 'all',
        'from' => Carbon::parse('2026-01-01'),
        'to' => Carbon::parse('2026-12-31'),
        'period' => 'year',
    ]))->build();

    expect($quarterReport['kpis']['responses'])->toBe(2)
        ->and($quarterReport['trend']['values'])->toBe([2])
        ->and($yearReport['kpis']['responses'])->toBe(4)
        ->and($yearReport['trend']['values'])->toBe([2, 2]);

    Gate::before(fn (): bool => true);
    $admin = User::create([
        'name' => 'Admin Calendar Report',
        'email' => 'admin.calendar@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $quarterPage = Livewire::actingAs($admin)
        ->withQueryParams(['period' => 'quarter', 'year' => '2026', 'quarter' => '1'])
        ->test(OrganizerSurveyReport::class)
        ->assertOk()
        ->assertSet('period', 'quarter')
        ->assertSet('year', 2026)
        ->assertSet('quarter', 1)
        ->assertSee('TW 1 2026')
        ->assertSee('Unduh Data Laporan TW 1 2026 (PDF)');
    $yearPage = Livewire::actingAs($admin)
        ->withQueryParams(['period' => 'year', 'year' => '2026'])
        ->test(OrganizerSurveyReport::class)
        ->assertOk()
        ->assertSet('period', 'year')
        ->assertSet('year', 2026)
        ->assertSee('Tahunan 2026')
        ->assertSee('Unduh Data Laporan Tahunan 2026 (PDF)');

    expect($quarterPage->html())->toMatch('/<span>Total respons masuk<\\/span>\\s*<strong>2<\\/strong>/')
        ->and($yearPage->html())->toMatch('/<span>Total respons masuk<\\/span>\\s*<strong>4<\\/strong>/');
});

test('multi-select filter aggregates data across multiple selected levels and programs', function (): void {
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level1 = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $level2 = QuestionnaireLevel::firstOrCreate(['code' => 'level_2'], ['name' => 'PBJP Level 2', 'sort_order' => 2, 'is_active' => true]);

    $sessionA = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level1->id,
        'name' => 'Pelaksana A', 'delivery_mode' => 'online', 'status' => 'open',
        'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);
    $sessionB = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level2->id,
        'name' => 'Pelaksana B', 'delivery_mode' => 'ujian_daerah', 'status' => 'open',
        'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);
    $sessionC = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level1->id,
        'name' => 'Pelaksana C', 'delivery_mode' => 'online', 'status' => 'open',
        'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);

    seedReportDataFor('peserta', $sessionA); // 2 submissions
    seedReportDataFor('peserta', $sessionB); // 2 submissions
    seedReportDataFor('peserta', $sessionC); // 2 submissions

    // Filter A and B only -> should aggregate 4 responses
    $reportMultiProgram = (new SurveyReportAnalytics('peserta', [
        'mode' => 'all',
        'levels' => [$level1->id, $level2->id],
        'programs' => [$sessionA->id, $sessionB->id],
        'from' => null,
        'to' => null,
    ]))->build();

    expect($reportMultiProgram['kpis']['responses'])->toBe(4)
        ->and($reportMultiProgram['kpis']['programs'])->toBe(2);

    Gate::before(fn (): bool => true);
    $admin = User::create(['name' => 'Admin Multi', 'email' => 'admin.multi@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);

    Livewire::actingAs($admin)
        ->withQueryParams([
            'levels' => [(string) $level1->id, (string) $level2->id],
            'programs' => [(string) $sessionA->id, (string) $sessionB->id],
        ])
        ->test(ParticipantSurveyReport::class)
        ->assertOk()
        ->assertSee('2 level terpilih')
        ->assertSee('2 program terpilih');
});

test('organizer survey report in no_topbar layout preserves minimized sidebar state on refresh', function (): void {
    Gate::before(fn (): bool => true);

    $admin = User::create([
        'name' => 'Admin No Topbar',
        'email' => 'admin.notopbar@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $admin->forceFill(['nav_layout' => 'no_topbar'])->save();
    PreferenceResolver::forget($admin);

    $this->actingAs($admin);

    Livewire::test(OrganizerSurveyReport::class)
        ->assertOk()
        ->assertSee('Hasil Kuesioner Penyelenggara')
        ->assertSee('Semua level')
        ->assertSee('Semua program')
        ->assertSee('startChartsAndReflow', false)
        ->assertSee('isChartFullscreen', false)
        ->assertSee('performReflow(true)', false)
        ->assertSee('.kuk-report:fullscreen > *:not(.report-fullscreen-floating):not(.chart-dropdown-menu)', false)
        ->assertSee('syncChartFullscreenLayout', false)
        ->assertSee('ensureTableElement', false)
        ->assertSee('has-fullscreen-data-table', false)
        ->assertSee('chart-fs-filter-modal', false)
        ->assertSee('data-chart-fs-open-filter', false)
        ->assertSee('data-chart-fs-open-menu', false)
        ->assertSee('data-chart-fs-exit', false)
        ->assertSee('handleChartFsFilterAction', false)
        ->assertSee('callServerChartFilter', false)
        ->assertSee('const exitedSingleChartFullscreen = !isSingleChartFullscreen && wasSingleChartFullscreen;', false)
        ->assertSee('restoreFloatingControlsHome', false)
        ->assertSee('restoreScrollPosition', false)
        ->assertSee('savedReportScrollTop', false)
        ->assertSee('_savedNormalWidth', false)
        ->assertDontSee('<div class="chart-fs-modal-dialog" @click.stop>', false);

    $headScript = FilamentView::renderHook(PanelsRenderHook::HEAD_END);
    $bodyEndScript = FilamentView::renderHook(PanelsRenderHook::BODY_END);

    expect((string) $headScript)
        ->toContain("root.setAttribute('data-enc-layout', 'no_topbar')")
        ->toContain('applyInitialNoTopbarState()')
        ->toContain("localStorage.getItem('_x_isOpenDesktop')")
        ->and((string) $bodyEndScript)
        ->toContain("previousBoundLayout === 'compact'")
        ->toContain('bindSidebarStateWatcher()');
});

test('fullscreen chart advanced filter returns isolated report dataset without mutating page filter state', function (): void {
    Gate::before(fn (): bool => true);

    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level1 = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $level2 = QuestionnaireLevel::firstOrCreate(['code' => 'level_2'], ['name' => 'PBJP Level 2', 'sort_order' => 2, 'is_active' => true]);

    $sessionOnline = AssessmentSession::create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level1->id,
        'name' => 'Program Online A',
        'delivery_mode' => 'online',
        'status' => 'open',
        'starts_at' => now(),
        'ends_at' => now()->addHour(),
    ]);
    $sessionOnsite = AssessmentSession::create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level2->id,
        'name' => 'Program Onsite B',
        'delivery_mode' => 'ujian_daerah',
        'status' => 'open',
        'starts_at' => now(),
        'ends_at' => now()->addHour(),
    ]);

    seedReportDataFor('pelaksana', $sessionOnline);
    seedReportDataFor('pelaksana', $sessionOnsite);

    $admin = User::create([
        'name' => 'Admin Chart Filter',
        'email' => 'admin.chartfilter@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);

    $component = Livewire::actingAs($admin)->test(OrganizerSurveyReport::class);
    $component->assertSet('mode', 'all');

    /** @var OrganizerSurveyReport $instance */
    $instance = $component->instance();
    $filtered = $instance->filterFullscreenChartData([
        'mode' => 'online',
        'levels' => [(string) $level1->id],
        'programs' => [(string) $sessionOnline->id],
        'period' => 'all',
    ]);

    expect($filtered['kpis']['responses'])->toBe(2)
        ->and($filtered['kpis']['programs'])->toBe(1)
        ->and($instance->mode)->toBe('all');
});

test('organizer report provides execution locations drilldown data and renders unified interactive chart panel', function (): void {
    Gate::before(fn (): bool => true);

    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => 'Uji Kompetensi Jabar',
        'delivery_mode' => 'ujian_daerah',
        'status' => 'open',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
    ]);

    $form = SurveyForm::firstOrCreate(['code' => 'FRM-pelaksana-drilldown'], ['name' => 'Form Pelaksana Drilldown', 'audience' => 'pelaksana', 'is_active' => true]);
    $version = SurveyFormVersion::firstOrCreate(['survey_form_id' => $form->id, 'version' => 1], ['status' => 'published']);

    SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'pelaksana',
        'execution_label' => 'BPSDM Jabar',
        'location' => 'Lab Komputer A',
        'status' => 'submitted',
        'completion_percentage' => 100,
        'submitted_at' => now(),
    ]);
    SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'pelaksana',
        'execution_label' => 'BPSDM Jabar',
        'location' => 'Lab Komputer B',
        'status' => 'submitted',
        'completion_percentage' => 100,
        'submitted_at' => now(),
    ]);
    SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'pelaksana',
        'execution_label' => 'BKD Jateng',
        'location' => 'Gedung CAT',
        'status' => 'submitted',
        'completion_percentage' => 100,
        'submitted_at' => now(),
    ]);

    $report = (new SurveyReportAnalytics('pelaksana', [
        'mode' => 'all',
        'level' => 'all',
        'program' => 'all',
        'from' => null,
        'to' => null,
    ]))->build();

    expect($report['breakdowns']['execution_label']['labels'])->toContain('BPSDM Jabar', 'BKD Jateng')
        ->and($report['execution_locations'])->toHaveKey('BPSDM Jabar')
        ->and($report['execution_locations']['BPSDM Jabar']['labels'])->toEqualCanonicalizing(['Lab Komputer A', 'Lab Komputer B'])
        ->and($report['execution_locations']['BPSDM Jabar']['total'])->toBe(2)
        ->and($report['execution_locations']['BKD Jateng']['labels'])->toBe(['Gedung CAT'])
        ->and($report['execution_locations']['BKD Jateng']['total'])->toBe(1);

    $admin = User::create([
        'name' => 'Admin Drilldown',
        'email' => 'admin.drilldown@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(OrganizerSurveyReport::class)
        ->assertOk()
        ->assertSee('report-drilldown-panel', false)
        ->assertSee('rp-bd-exec-back-btn', false)
        ->assertSee('chart-fs-drilldown-back', false)
        ->assertSee('chart-fs-limit-toggle', false)
        ->assertSee('chart-fs-progress-banner', false)
        ->assertSee('showEagerLoadingProgress', false)
        ->assertSee('switchToExecutionDrilldown', false)
        ->assertDontSee('Semua TUK', false);
});
