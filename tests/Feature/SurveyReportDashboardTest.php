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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function seedReportDataFor(string $audience, AssessmentSession $session): void
{
    $form = SurveyForm::create(['code' => 'FRM-'.$audience, 'name' => 'Form '.$audience, 'audience' => $audience, 'is_active' => true]);
    $version = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published']);
    $section = SurveySection::create(['survey_form_version_id' => $version->id, 'code' => 'SEC-1', 'title' => 'Kesiapan TUK', 'sort_order' => 1]);
    $scale = SurveyQuestion::create(['survey_section_id' => $section->id, 'code' => 'Q-1', 'type' => 'linear_scale', 'label' => 'Sarana siap digunakan', 'is_required' => true, 'is_active' => true, 'sort_order' => 1, 'config' => ['scale_min' => 1, 'scale_max' => 4]]);
    $radio = SurveyQuestion::create(['survey_section_id' => $section->id, 'code' => 'Q-2', 'type' => 'radio', 'label' => 'Ada indikasi kecurangan?', 'is_required' => true, 'is_active' => true, 'sort_order' => 2]);
    $yes = SurveyOption::create(['survey_question_id' => $radio->id, 'label' => 'Ya', 'value' => 'ya', 'sort_order' => 1, 'is_active' => true]);
    $no = SurveyOption::create(['survey_question_id' => $radio->id, 'label' => 'Tidak', 'value' => 'tidak', 'sort_order' => 2, 'is_active' => true]);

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
            ->assertSee('rp-trend', false);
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
