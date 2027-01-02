<?php

declare(strict_types=1);

use App\Filament\Pages\QuestionnaireReport;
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
use App\Services\SurveyAnswerStatistics;
use App\Services\SurveyReportAnalytics;
use App\Support\PesertaLevelOneClusters;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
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
        ['peserta', 'Hasil Kuesioner Peserta'],
        ['pengawas', 'Hasil Kuesioner Pengawas'],
        ['pelaksana', 'Hasil Kuesioner Penyelenggara'],
    ] as [$audience, $heading]) {
        Livewire::actingAs($admin)
            ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => $audience])
            ->test(QuestionnaireReport::class)
            ->assertOk()
            ->assertSee($heading)
            ->assertSee('Kesiapan TUK')
            ->assertSee('UNDUH BUKU LAPORAN')
            ->assertSee('Siapkan &amp; unduh', false)
            ->assertSee('data-report-download-period', false)
            ->assertSee('data-report-book-progress', false)
            ->assertSee('report-book-data', false)
            ->assertSee('KATA PENGANTAR')
            ->assertSee('DAFTAR ISI')
            ->assertSee('RINGKASAN EKSEKUTIF')
            ->assertSee('Jan–Mar')
            ->assertSee('Okt–Des')
            ->assertSee('Tahunan')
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

    Livewire::actingAs($admin)->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana'])->test(QuestionnaireReport::class)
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
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana', 'period' => 'quarter', 'year' => '2026', 'quarter' => '1'])
        ->test(QuestionnaireReport::class)
        ->assertOk()
        ->assertSet('period', 'quarter')
        ->assertSet('year', 2026)
        ->assertSet('quarter', 1)
        ->assertSee('TW 1 2026')
        ->assertSee('Unduh Buku Laporan TW 1 2026 (PDF)');
    $yearPage = Livewire::actingAs($admin)
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana', 'period' => 'year', 'year' => '2026'])
        ->test(QuestionnaireReport::class)
        ->assertOk()
        ->assertSet('period', 'year')
        ->assertSet('year', 2026)
        ->assertSee('Tahunan 2026')
        ->assertSee('Unduh Buku Laporan Tahunan 2026 (PDF)');

    expect($quarterPage->html())->toMatch('/<span>Total respons masuk<\\/span>\\s*<strong>2<\\/strong>/')
        ->and($yearPage->html())->toMatch('/<span>Total respons masuk<\\/span>\\s*<strong>4<\\/strong>/');
});

test('annual report in the running year combines TW 1 through the current quarter', function (): void {
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $sessionDates = ['2026-02-10', '2026-05-12', '2026-08-20'];
    foreach ($sessionDates as $index => $date) {
        $session = AssessmentSession::create([
            'questionnaire_type_id' => $type->id,
            'questionnaire_level_id' => $level->id,
            'name' => 'Pelaksana Tahunan '.($index + 1),
            'delivery_mode' => 'ujian_daerah',
            'status' => 'closed',
            'starts_at' => now(),
            'ends_at' => now()->addDay(),
        ]);
        seedReportDataFor('pelaksana', $session);
        SurveySubmission::query()->where('assessment_session_id', $session->id)->update([
            'assessment_date' => $date,
            'submitted_at' => $date.' 10:00:00',
        ]);
    }

    Gate::before(fn (): bool => true);
    $admin = User::create([
        'name' => 'Admin Annual Report',
        'email' => 'admin.annual@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);

    $this->travelTo(Carbon::parse('2026-06-15'));

    $page = Livewire::actingAs($admin)
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana', 'period' => 'year', 'year' => '2026'])
        ->test(QuestionnaireReport::class)
        ->assertOk()
        ->assertSee('Tahunan 2026 (TW 1–TW 2)')
        ->assertSee('Unduh Buku Laporan Tahunan 2026 (PDF)');

    expect($page->html())->toMatch('/<span>Total respons masuk<\\/span>\\s*<strong>4<\\/strong>/');

    $summaries = $page->instance()->annualQuarterSummaries();
    expect(array_column($summaries, 'label'))->toBe(['TW 1', 'TW 2'])
        ->and(array_column($summaries, 'responses'))->toBe([2, 2]);

    $this->travelTo(Carbon::parse('2027-01-10'));

    Livewire::actingAs($admin)
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana', 'period' => 'year', 'year' => '2026'])
        ->test(QuestionnaireReport::class)
        ->assertSee('Tahunan 2026 (TW 1–TW 4)');
});

test('breakdowns report the total number of categories beyond the top ten', function (): void {
    $session = AssessmentSession::create([
        'name' => 'Pelaksana Banyak Instansi',
        'delivery_mode' => 'online',
        'status' => 'closed',
        'starts_at' => now(),
        'ends_at' => now()->addDay(),
    ]);
    seedReportDataFor('peserta', $session);
    $submission = SurveySubmission::query()->where('assessment_session_id', $session->id)->firstOrFail();
    foreach (range(1, 12) as $number) {
        $copy = $submission->replicate();
        $copy->institution = 'Instansi '.$number;
        $copy->save();
    }

    $report = (new SurveyReportAnalytics('peserta', ['mode' => 'all', 'level' => 'all', 'program' => 'all', 'from' => null, 'to' => null, 'period' => 'all']))->build();

    expect($report['breakdowns']['institution']['labels'])->toHaveCount(10)
        ->and($report['breakdowns']['institution']['category_total'])->toBeGreaterThan(10)
        ->and($report['breakdowns']['institution']['response_total'])->toBeGreaterThanOrEqual(12);
});

test('multi-select filter aggregates programs while each report page stays on its own questionnaire level', function (): void {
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
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'peserta',
            'levels' => [(string) $level2->id],
            'programs' => [(string) $sessionA->id, (string) $sessionB->id, (string) $sessionC->id],
        ])
        ->test(QuestionnaireReport::class)
        ->assertOk()
        ->assertSee($level1->name)
        ->assertSet('programIds', [(string) $sessionA->id, (string) $sessionC->id])
        ->assertSee('2 program terpilih')
        ->assertDontSee('Pelaksana B');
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

    Livewire::withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana'])->test(QuestionnaireReport::class)
        ->assertOk()
        ->assertSee('Hasil Kuesioner Penyelenggara')
        ->assertSee('Level kuesioner')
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

    $component = Livewire::actingAs($admin)->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana'])->test(QuestionnaireReport::class);
    $component->assertSet('mode', 'all');

    /** @var QuestionnaireReport $instance */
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
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana'])->test(QuestionnaireReport::class)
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

test('organizer report for level 1 groups scale questions into PUK clusters like the excel recap', function (): void {
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level1 = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $level3 = QuestionnaireLevel::firstOrCreate(['code' => 'pbjp_level_3'], ['name' => 'PBJP Level 3', 'sort_order' => 2, 'is_active' => true]);
    $session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level1->id,
        'name' => 'PUK Level 1', 'delivery_mode' => 'ujian_daerah', 'status' => 'open',
        'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);

    $form = SurveyForm::create(['code' => 'FRM-PUK-L1', 'name' => 'Form PUK Level 1', 'audience' => 'pelaksana', 'is_active' => true]);
    $version = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published']);
    $section = SurveySection::create(['survey_form_version_id' => $version->id, 'code' => 'SEC-PUK', 'title' => 'Pendapat', 'sort_order' => 1]);
    $scaleConfig = ['scale_min' => 1, 'scale_max' => 5];
    $questionScores = [
        ['Pengawas Ujian melakukan koordinasi dengan panitia dari Pelaksana Uji Kompetensi untuk persiapan pelaksanaan Uji Kompetensi Level-1 PBJ', [5, 4]],
        ['Pengawas Ujian melakukan pemeriksaan TUK paling lambat 1 (satu) hari sebelum pelaksanaan Uji Kompetensi Level-1 PBJ.', [5, 5]],
        ['Proses pengajuaan permohonan Uji Kompetensi Level-1 dan approval Peserta Sertifikasi melalui portal ppsdm.lkpp.go.id berfungsi dengan baik', [3, 4]],
        ['Sarana siap digunakan', [1, 1]],
    ];

    $submissions = collect([0, 1])->map(fn (int $i): SurveySubmission => SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'pelaksana',
        'respondent_name' => 'PUK '.$i,
        'status' => 'submitted',
        'completion_percentage' => 100,
        'submitted_at' => now(),
    ]));

    foreach ($questionScores as $order => [$label, $scores]) {
        $question = SurveyQuestion::create([
            'survey_section_id' => $section->id, 'code' => 'Q-'.$order, 'type' => 'linear_scale', 'label' => $label,
            'is_required' => true, 'is_active' => true, 'sort_order' => $order + 1, 'config' => $scaleConfig,
        ]);

        foreach ($scores as $i => $score) {
            SurveyAnswer::create(['survey_submission_id' => $submissions[$i]->id, 'survey_question_id' => $question->id, 'value_number' => $score]);
        }
    }

    $this->artisan('survey:assign-clusters')->assertSuccessful();

    $buildReport = fn (array $levels): array => (new SurveyReportAnalytics('pelaksana', [
        'mode' => 'all', 'levels' => $levels, 'level' => $levels === [] ? 'all' : $levels,
        'programs' => [], 'program' => 'all', 'from' => null, 'to' => null,
    ]))->build();

    $report = $buildReport([(string) $level1->id]);

    expect($report['section_grouping'])->toBe('cluster')
        ->and(array_column($report['sections'], 'title'))->toBe(['Pengawas Ujian', 'Sistem'])
        ->and($report['section_chart']['index_labels'])->toBe(['Pengawas Ujian', 'Sistem'])
        ->and($report['section_chart']['index_values'])->toBe([95.0, 70.0]);

    $pengawas = $report['sections'][0];
    expect($pengawas['average_score'])->toBe(4.75)
        ->and(array_column($pengawas['questions'], 'number'))->toBe([1, 2])
        ->and($pengawas['questions'][0]['average_score'])->toBe(4.5)
        ->and($pengawas['questions'][0]['total_score'])->toBe(9.0)
        ->and(array_column($pengawas['questions'][0]['distribution'], 'count'))->toBe([0, 0, 0, 1, 1]);

    expect($report['section_grouping_meta']['scope_note'])->toBeNull();

    $detail = $report['level_one_detail'];
    $firstRow = $detail['tables'][0]['rows'][0];
    expect($detail['sheet'])->toBe('PUK')
        ->and(array_column($detail['tables'], 'title'))->toBe(['Pendapat'])
        ->and($detail['tables'][0]['has_scale'])->toBeTrue()
        ->and(array_column($detail['tables'][0]['rows'], 'number'))->toBe(['1', '2', '12'])
        ->and(array_column($detail['tables'][0]['rows'], 'cluster'))->toBe(['Pengawas Ujian', 'Pengawas Ujian', 'Sistem'])
        ->and($firstRow['label'])->toStartWith('Pengawas Ujian melakukan koordinasi')
        ->and(array_column($firstRow['weights'], 'label'))->toBe(['1', '2', '3', '4', '5'])
        ->and(array_column($firstRow['weights'], 'quantity'))->toBe([0, 0, 0, 1, 1])
        ->and(array_column($firstRow['weights'], 'total'))->toBe([0, 0, 0, 4, 5])
        ->and($firstRow['answer_count'])->toBe(2)
        ->and($firstRow['score_total'])->toBe(9.0)
        ->and($firstRow['average'])->toBe(4.5)
        ->and(array_column($detail['clusters'], 'title'))->toBe(['Pengawas Ujian', 'Sistem'])
        ->and(array_column($detail['clusters'], 'value'))->toBe([95.0, 70.0]);

    // Data level lain tidak ikut dihitung saat kluster ditampilkan tanpa filter level.
    $level3Session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level3->id,
        'name' => 'PUK Level 3', 'delivery_mode' => 'ujian_daerah', 'status' => 'open',
        'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);
    $level3Submission = SurveySubmission::create([
        'survey_form_version_id' => $version->id, 'assessment_session_id' => $level3Session->id,
        'respondent_type' => 'pelaksana', 'respondent_name' => 'PUK Level 3', 'status' => 'submitted',
        'completion_percentage' => 100, 'submitted_at' => now(),
    ]);
    SurveyQuestion::query()->where('survey_section_id', $section->id)->get()->each(
        fn (SurveyQuestion $question) => SurveyAnswer::create(['survey_submission_id' => $level3Submission->id, 'survey_question_id' => $question->id, 'value_number' => 1]),
    );

    $defaultReport = $buildReport([]);
    expect($defaultReport['section_grouping'])->toBe('cluster')
        ->and($defaultReport['section_chart']['index_values'])->toBe([95.0, 70.0])
        ->and($defaultReport['section_grouping_meta']['scope_note'])->toContain('Level 1')
        ->and($defaultReport['kpis']['responses'])->toBe(3)
        ->and($buildReport([(string) $level1->id, (string) $level3->id])['section_grouping'])->toBe('section')
        ->and($buildReport([(string) $level3->id])['section_grouping'])->toBe('section')
        ->and((new SurveyReportAnalytics('peserta', [
            'mode' => 'all', 'levels' => [(string) $level1->id], 'level' => [(string) $level1->id],
            'programs' => [], 'program' => 'all', 'from' => null, 'to' => null,
        ]))->build()['section_grouping'])->toBe('section');

    Gate::before(fn (): bool => true);
    $admin = User::create(['name' => 'Admin PUK', 'email' => 'admin.puk@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);

    Livewire::actingAs($admin)
        ->withQueryParams(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana'])->test(QuestionnaireReport::class)
        ->assertOk()
        ->assertSee('KLUSTER PUK LEVEL 1')
        ->assertSee('FORMAT REKAP EXCEL PUK')
        ->assertSeeInOrder(['No', 'Pertanyaan', 'Bobot', 'Kuantitas', 'Total', 'Rata-rata', 'Kluster'])
        ->assertSee('Ringkasan nilai kluster')
        ->assertDontSee('data-label="Subpertanyaan"', false);
});

test('supervisor report for level 1 groups yes/no questions into pengawas clusters like the excel recap', function (): void {
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level1 = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level1->id,
        'name' => 'Pengawas Level 1', 'delivery_mode' => 'ujian_daerah', 'status' => 'open',
        'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);

    $form = SurveyForm::create(['code' => 'FRM-PENGAWAS-L1', 'name' => 'Form Pengawas Level 1', 'audience' => 'pengawas', 'is_active' => true]);
    $version = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published']);
    $section = SurveySection::create(['survey_form_version_id' => $version->id, 'code' => 'SEC-PENGAWAS', 'title' => 'Evaluasi', 'sort_order' => 1]);

    $submissions = collect([0, 1, 2])->map(fn (int $i): SurveySubmission => SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'pengawas',
        'respondent_name' => 'Pengawas '.$i,
        'status' => 'submitted',
        'completion_percentage' => 100,
        'submitted_at' => now(),
    ]));

    $yesNoQuestions = [
        ['Pelaksana Uji Kompetensi komunikatif dan kooperatif dalam berkoordinasi terkait persiapan dan penyelenggaraan Uji Kompetensi Level-1 PBJ.', ['Iya', 'Iya', 'Tidak']],
        ['Terdapat kesalahan Nama, NIK, NIP/NRP atau Instansi pada Daftar Hadir.', ['Tidak', 'Tidak', 'Tidak']],
        ['User Tambahan Waktu digunakan.', ['Iya', 'Tidak', 'Tidak']],
        ['Peserta Sertifikasi membawa Identitas Diri Asli berupa KTP/Paspor/SIM/Kartu Tanda Pengenal Pegawai.', ['Ya', 'Ya', 'Ya']],
    ];

    foreach ($yesNoQuestions as $order => [$label, $answers]) {
        $question = SurveyQuestion::create([
            'survey_section_id' => $section->id, 'code' => 'Q-YN-'.$order, 'type' => 'radio', 'label' => $label,
            'is_required' => true, 'is_active' => true, 'sort_order' => $order + 1,
        ]);
        $options = collect(['Iya', 'Ya', 'Tidak'])->mapWithKeys(fn (string $optionLabel, int $i): array => [
            $optionLabel => SurveyOption::create(['survey_question_id' => $question->id, 'value' => strtolower($optionLabel), 'label' => $optionLabel, 'sort_order' => $i + 1, 'is_active' => true]),
        ]);

        foreach ($answers as $i => $answerLabel) {
            $answer = SurveyAnswer::create(['survey_submission_id' => $submissions[$i]->id, 'survey_question_id' => $question->id, 'value_text' => $answerLabel]);
            $answer->options()->attach($options[$answerLabel]->id);
        }
    }

    $scaleQuestion = SurveyQuestion::create([
        'survey_section_id' => $section->id, 'code' => 'Q-SCALE', 'type' => 'linear_scale',
        'label' => 'Spesifikasi sarana dan prasarana telah sesuai dengan Lembar Kesiapan Sarana dan Prasarana yang terlampir dalam portal ppsdm.lkpp.go.id.',
        'is_required' => true, 'is_active' => true, 'sort_order' => 10, 'config' => ['scale_min' => 1, 'scale_max' => 4],
    ]);
    foreach ([4, 3, 1] as $i => $score) {
        SurveyAnswer::create(['survey_submission_id' => $submissions[$i]->id, 'survey_question_id' => $scaleQuestion->id, 'value_number' => $score]);
    }

    $this->artisan('survey:assign-clusters')->assertSuccessful();

    $report = (new SurveyReportAnalytics('pengawas', [
        'mode' => 'all', 'levels' => [(string) $level1->id], 'level' => [(string) $level1->id],
        'programs' => [], 'program' => 'all', 'from' => null, 'to' => null,
    ]))->build();

    expect($report['section_grouping'])->toBe('cluster')
        ->and($report['section_grouping_meta']['sheet'])->toBe('PENGAWAS')
        ->and($report['section_chart']['index_labels'])->toBe(['Pelaksana Uji Kompetensi', 'Level-1'])
        ->and($report['section_chart']['index_values'])->toBe([77.8, 66.7]);

    $pelaksana = $report['sections'][0];
    expect(array_column($pelaksana['questions'], 'number'))->toBe([1, 2, 5])
        ->and(array_column($pelaksana['questions'], 'expected_answer'))->toBe(['Ya', 'Ya', 'Tidak'])
        ->and(array_column($pelaksana['questions'], 'index'))->toBe([66.7, 66.7, 100.0])
        ->and($pelaksana['questions'][0]['distribution'])->toBe([
            ['label' => 'Ya', 'count' => 2, 'pct' => 66.7],
            ['label' => 'Tidak', 'count' => 1, 'pct' => 33.3],
        ]);

    $detail = $report['level_one_detail'];
    $rows = $detail['tables'][0]['rows'];
    expect($detail['sheet'])->toBe('PENGAWAS')
        ->and($detail['tables'][0]['has_scale'])->toBeFalse()
        ->and(array_column($rows, 'number'))->toBe(['1', '5', '8', '2'])
        ->and(array_column($rows, 'cluster'))->toBe(['Pelaksana Uji Kompetensi', 'Pelaksana Uji Kompetensi', 'Level-1', 'Pelaksana Uji Kompetensi'])
        ->and(array_column($rows, 'conclusion'))->toBe([66.7, 100.0, 66.7, 66.7])
        ->and(array_column($rows, 'expected_answer'))->toBe(['Ya', 'Tidak', 'Tidak', 'Ya'])
        ->and($rows[0]['responses'])->toBe([
            ['label' => 'Ya', 'count' => 2, 'pct' => 66.7],
            ['label' => 'Tidak', 'count' => 1, 'pct' => 33.3],
        ])
        ->and($rows[0]['answer_count'])->toBe(3);

    expect((new SurveyReportAnalytics('pengawas', [
        'mode' => 'all', 'levels' => [], 'level' => 'all',
        'programs' => [], 'program' => 'all', 'from' => null, 'to' => null,
    ]))->build()['section_grouping'])->toBe('cluster');
});

test('participant report for level 1 groups yes/no, scale, and grid questions into peserta clusters like the excel recap', function (): void {
    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level1 = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level1->id,
        'name' => 'Peserta Level 1', 'delivery_mode' => 'ujian_daerah', 'status' => 'open',
        'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);

    $form = SurveyForm::create(['code' => 'FRM-PESERTA-L1', 'name' => 'Form Peserta Level 1', 'audience' => 'peserta', 'is_active' => true]);
    $version = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published']);
    $section = SurveySection::create(['survey_form_version_id' => $version->id, 'code' => 'SEC-PESERTA', 'title' => 'Penilaian', 'sort_order' => 1]);

    $submissions = collect([0, 1])->map(fn (int $i): SurveySubmission => SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'respondent_type' => 'peserta',
        'respondent_name' => 'Peserta '.$i,
        'status' => 'submitted',
        'completion_percentage' => 100,
        'submitted_at' => now(),
    ]));

    $sortOrder = 0;
    $choiceQuestion = function (string $questionType, string $label, array $optionLabels, array $answers) use ($section, $submissions, &$sortOrder): void {
        $sortOrder++;
        $question = SurveyQuestion::create([
            'survey_section_id' => $section->id, 'code' => 'Q-'.$sortOrder, 'type' => $questionType, 'label' => $label,
            'is_required' => true, 'is_active' => true, 'sort_order' => $sortOrder,
        ]);
        $options = collect($optionLabels)->mapWithKeys(fn (string $optionLabel, int $i): array => [
            $optionLabel => SurveyOption::create(['survey_question_id' => $question->id, 'value' => 'opt-'.$i, 'label' => $optionLabel, 'sort_order' => $i + 1, 'is_active' => true]),
        ]);

        foreach ($answers as $i => $answerLabel) {
            $answer = SurveyAnswer::create(['survey_submission_id' => $submissions[$i]->id, 'survey_question_id' => $question->id, 'value_text' => $answerLabel]);
            $answer->options()->attach($options[$answerLabel]->id);
        }
    };

    $choiceQuestion('select', 'Peserta membuat akun dan mendaftar Ujian pada portal ppsdm.lkpp.go.id secara mandiri', ['Iya', 'Tidak'], ['Iya', 'Tidak']);
    $choiceQuestion('select', 'Peserta mengalami kendala saat membuat akun dan mendaftar Ujian', ['Iya', 'Tidak'], ['Tidak', 'Tidak']);
    $choiceQuestion('checkbox', 'Pengawas ujian sering memainkan gadget pada saat ujian berlangsung (selama 2 jam pelaksanaan ujian).', ['Iya', 'Tidak'], ['Iya', 'Tidak']);
    $choiceQuestion('radio', 'Apakah Anda lulus dalam uji kompetensi sertifikasi PBJP Level-1?', ['Lulus', 'Belum Lulus'], ['Lulus', 'Belum Lulus']);
    $choiceQuestion('radio', 'Menurut saya, waktu ideal untuk menyelesaikan keseluruhan soal maksimal: [90 Menit]', ['Sangat Tidak Setuju', 'Tidak Setuju', 'Setuju', 'Sangat Setuju'], ['Tidak Setuju', 'Sangat Tidak Setuju']);
    $choiceQuestion('select', 'Pekerjaan', ['ASN', 'Lainnya'], ['ASN', 'Lainnya']);
    $choiceQuestion('checkbox', 'Menurut saya, faktor yang paling penting dalam menentukan kelulusan yaitu', ['Motivasi', 'Fokus'], ['Motivasi', 'Fokus']);

    $scale = SurveyQuestion::create([
        'survey_section_id' => $section->id, 'code' => 'Q-SCALE', 'type' => 'linear_scale',
        'label' => 'Membawa modul/regulasi membantu saya dalam menjawab soal-soal ujian.',
        'is_required' => true, 'is_active' => true, 'sort_order' => 50, 'config' => ['scale_min' => 1, 'scale_max' => 4],
    ]);
    foreach ([4, 2] as $i => $score) {
        SurveyAnswer::create(['survey_submission_id' => $submissions[$i]->id, 'survey_question_id' => $scale->id, 'value_number' => $score]);
    }

    $grid = SurveyQuestion::create([
        'survey_section_id' => $section->id, 'code' => 'Q-GRID', 'type' => 'multiple_grid', 'label' => 'Saya sudah optimal dalam:',
        'is_required' => false, 'is_active' => true, 'sort_order' => 60,
        'config' => [
            'grid_rows' => ['Persiapan Ujian', 'Mempelajari Modul/ Bahan ajar pelatihan PBJP', 'Mempelajari Peraturan / Regulasi PBJP'],
            'grid_columns' => ['Sangat Tidak Setuju', 'Tidak Setuju', 'Setuju', 'Sangat Setuju'],
        ],
    ]);
    SurveyAnswer::create(['survey_submission_id' => $submissions[0]->id, 'survey_question_id' => $grid->id, 'value_json' => ['Persiapan Ujian' => 'Setuju', 'Mempelajari Modul/ Bahan ajar pelatihan PBJP' => 'Sangat Setuju']]);
    SurveyAnswer::create(['survey_submission_id' => $submissions[1]->id, 'survey_question_id' => $grid->id, 'value_json' => ['Persiapan Ujian' => 'Sangat Setuju']]);

    $this->artisan('survey:assign-clusters')->assertSuccessful();

    $report = (new SurveyReportAnalytics('peserta', [
        'mode' => 'all', 'levels' => [(string) $level1->id], 'level' => [(string) $level1->id],
        'programs' => [], 'program' => 'all', 'from' => null, 'to' => null,
    ]))->build();

    expect($report['section_grouping'])->toBe('cluster')
        ->and($report['section_grouping_meta']['sheet'])->toBe('PESERTA')
        ->and($report['section_chart']['index_labels'])->toBe(['Sistem', 'Pengawas Ujian', 'Level-1', 'Materi Uji Kompetensi'])
        ->and($report['section_chart']['index_values'])->toBe([75.0, 50.0, 50.0, 75.0]);

    $sections = collect($report['sections'])->keyBy('title');

    expect(array_column($sections['Sistem']['questions'], 'expected_answer'))->toBe(['Ya', 'Tidak'])
        ->and(array_column($sections['Sistem']['questions'], 'index'))->toBe([50.0, 100.0])
        ->and($sections['Sistem']['questions'][0]['label'])->toStartWith('A1. ')
        ->and($sections['Pengawas Ujian']['questions'][0]['label'])->toStartWith('C5. ')
        ->and($sections['Pengawas Ujian']['questions'][0]['expected_answer'])->toBe('Tidak');

    // Seperti kolom Kluster di Excel, butir "Peserta yang tidak lulus" termasuk kluster Materi Uji Kompetensi.
    $materi = $sections['Materi Uji Kompetensi'];
    expect(array_column($materi['questions'], 'label'))->toBe([
        'E4. Saya sudah optimal dalam: [Persiapan Ujian]',
        'E5. Saya sudah optimal dalam: [Mempelajari Modul/ Bahan ajar pelatihan PBJP]',
        'F1. Membawa modul/regulasi membantu saya dalam menjawab soal-soal ujian.',
        'F5. Menurut saya, waktu ideal untuk menyelesaikan keseluruhan soal maksimal: [90 Menit]',
    ])
        ->and(array_column($materi['questions'], 'average_score'))->toBe([3.5, 4.0, 3.0, 1.5])
        ->and($materi['average_score'])->toBe(3.0)
        ->and(array_column($materi['questions'][0]['distribution'], 'count'))->toBe([0, 0, 1, 1]);

    $rows = $report['level_one_detail']['tables'][0]['rows'];
    $rowsByNumber = collect($rows)->keyBy('number');
    expect($report['level_one_detail']['sheet'])->toBe('PESERTA')
        ->and(array_column($rows, 'number'))->toBe(['1', '2', '3', '4', '5', '6', '7', '8.1', '8.2'])
        ->and(array_column($rows, 'kind'))->toBe(['yes_no', 'yes_no', 'yes_no', 'yes_no', 'scale', 'choice', 'scale', 'scale', 'scale'])
        ->and($rowsByNumber['6']['cluster'])->toBe('Materi Uji Kompetensi')
        ->and(array_column($rowsByNumber['6']['responses'], 'label'))->toBe(['Motivasi', 'Fokus'])
        ->and($rowsByNumber['8.1']['label'])->toBe('Saya sudah optimal dalam: [Persiapan Ujian]')
        ->and($rowsByNumber['8.1']['cluster'])->toBe('Materi Uji Kompetensi')
        ->and(array_column($rowsByNumber['8.1']['weights'], 'quantity'))->toBe([0, 0, 1, 1])
        ->and($rowsByNumber['8.1']['average'])->toBe(3.5)
        ->and(PesertaLevelOneClusters::match('Peserta telah menyimpan informasi akun (username dan password) ppsdm.lkpp.go.id')['cluster_label'])
        ->toBe('Sistem/ Pengawas Ujian/ Pelaksana Uji Kompetensi');

    expect((new SurveyReportAnalytics('peserta', [
        'mode' => 'all', 'levels' => [], 'level' => 'all',
        'programs' => [], 'program' => 'all', 'from' => null, 'to' => null,
    ]))->build()['section_grouping'])->toBe('cluster');
});

test('choice answers count the chosen options and fall back to the written text', function (): void {
    $session = AssessmentSession::create(['name' => 'BKD Pilihan', 'delivery_mode' => 'ujian_daerah', 'status' => 'open']);
    seedReportDataFor('pelaksana', $session);
    $radio = SurveyQuestion::query()->where('code', 'Q-2')->sole();
    $blankOption = SurveyOption::create(['survey_question_id' => $radio->id, 'value' => 'kosong', 'label' => ' ', 'sort_order' => 3, 'is_active' => true]);

    foreach ([['value_text' => 'Lainnya'], ['value_text' => 'lainnya '], ['value_text' => 'Lainnya'], ['value_json' => ['Teks A', ' ', 'Teks B']], ['value_text' => 'Dari teks', 'option' => $blankOption->id]] as $answer) {
        $submission = SurveySubmission::query()->first()->replicate();
        $submission->save();
        $saved = SurveyAnswer::create(['survey_submission_id' => $submission->id, 'survey_question_id' => $radio->id, ...Arr::except($answer, 'option')]);
        $saved->options()->attach($answer['option'] ?? []);
    }

    $statistics = SurveyAnswerStatistics::for(SurveySubmission::query())->questions()[$radio->id];

    expect($statistics['n'])->toBe(7)
        ->and($statistics['dist'])->toBe(['Tidak' => 1, 'Ya' => 1, 'Lainnya' => 2, 'lainnya' => 1, 'Teks A' => 1, 'Teks B' => 1, 'Dari teks' => 1]);
});
