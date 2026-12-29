<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAnswer;
use App\Models\SurveyCluster;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\SurveyFormBuilder;
use App\Services\SurveyReportAnalytics;
use App\Services\SurveyResultImportService;
use App\Support\ConditionalQuestion;
use App\Support\LevelOneForms;
use Database\Seeders\LevelOneTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana', 'super_admin'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
    $this->seed(LevelOneTemplateSeeder::class);
});

function levelOneVersion(string $audience): SurveyFormVersion
{
    return SurveyForm::query()->where('code', LevelOneTemplateSeeder::formCode($audience))->sole()
        ->versions()->where('status', 'published')->with('sections.questions.options')->sole();
}

/**
 * @return Collection<int, SurveyQuestion>
 */
function levelOneQuestions(string $audience): Collection
{
    return levelOneVersion($audience)->sections->flatMap->questions->values();
}

function levelOneSession(string $deliveryMode = 'tuk_sewaktu_terpusat'): AssessmentSession
{
    return AssessmentSession::create([
        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', 'level_1')->sole()->id,
        'name' => 'Uji Kompetensi Level 1', 'delivery_mode' => $deliveryMode, 'location' => 'Aula', 'status' => 'open',
        'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(4),
    ]);
}

function levelOneParticipant(AssessmentSession $session): User
{
    $user = User::create([
        'name' => 'Peserta Level Satu', 'email' => 'peserta.l1@example.com', 'password' => 'password123',
        'account_status' => 'approved', 'approved_at' => now(),
    ]);
    $user->forceFill(['terms_accepted_at' => now()])->save();
    $user->assignRole('peserta');
    $session->sessionMembers()->create(['user_id' => $user->id, 'full_name' => $user->name, 'email' => $user->email, 'role' => 'peserta']);

    return $user;
}

/**
 * Jawaban lengkap untuk semua pertanyaan peserta kecuali bagian "Tidak Lulus".
 *
 * @return array<int, mixed>
 */
function levelOneAnswers(string $passed): array
{
    $questions = levelOneQuestions('peserta');
    $conditions = ConditionalQuestion::conditions($questions);

    return $questions
        ->reject(fn (SurveyQuestion $question): bool => isset($conditions[$question->id]))
        ->mapWithKeys(fn (SurveyQuestion $question): array => [$question->id => match ($question->type) {
            'radio' => (string) ($question->code === LevelOneForms::PASSED_QUESTION_CODE
                ? $question->options->firstWhere('label', $passed)->id
                : $question->options->first()->id),
            'checkbox' => [(string) $question->options->first()->id],
            default => '4',
        }])
        ->all();
}

test('the seeder publishes the three Level 1 templates and puts every scored question in its cluster', function (string $audience, int $questionCount, array $unclustered): void {
    $form = SurveyForm::query()->where('code', LevelOneTemplateSeeder::formCode($audience))->with('clusterScheme')->sole();
    $questions = levelOneQuestions($audience);
    $catalogItems = collect($form->clusterScheme->settings['catalog'])->pluck('code')->filter()->map(strval(...));
    $coveredItems = $questions->map(fn (SurveyQuestion $question): string => (string) ($question->config[SurveyCluster::CONFIG_ITEM] ?? ''))->filter();

    expect($form->clusterScheme->code)->toBe('level_1_'.$audience)
        ->and($questions)->toHaveCount($questionCount)
        ->and($questions->whereNull('survey_cluster_id')->pluck('label')->all())->toBe($unclustered)
        ->and($coveredItems->sort()->values()->all())->toBe($catalogItems->sort()->values()->all());
})->with([
    'peserta' => ['peserta', 41, []],
    'PUK' => ['pelaksana', 15, ['Masukan/Saran']],
    'pengawas' => ['pengawas', 11, []],
]);

test('running the seeder again leaves the templates as they are', function (): void {
    SurveyForm::query()->where('code', LevelOneTemplateSeeder::formCode('peserta'))->sole()->update(['name' => 'Nama dari admin']);

    $this->seed(LevelOneTemplateSeeder::class);

    expect(SurveyForm::query()->where('code', 'like', 'TPL-L1-%')->count())->toBe(3)
        ->and(SurveyForm::query()->where('name', 'Nama dari admin')->count())->toBe(1);
});

test('a Level 1 session uses the template for every TUK type', function (string $deliveryMode): void {
    $session = levelOneSession($deliveryMode);

    foreach (['peserta', 'pelaksana', 'pengawas'] as $audience) {
        expect($session->resolveActiveFormVersion($audience)?->form->code)->toBe(LevelOneTemplateSeeder::formCode($audience));
    }
})->with(['tuk_sewaktu_tersebar', 'tuk_sewaktu_terpusat', 'tuk_mandiri']);

test('a participant who passed submits without the questions for participants who failed', function (): void {
    $session = levelOneSession();
    $participant = levelOneParticipant($session);
    $failedOnly = levelOneQuestions('peserta')->firstWhere('label', 'Meskipun saya tidak lulus, saya akan semangat mengikuti ujian berikutnya');

    $this->actingAs($participant)->get(route('portal.program.open', $session))
        ->assertOk()
        ->assertSee('data-show-if-name="answers['.levelOneQuestions('peserta')->firstWhere('code', LevelOneForms::PASSED_QUESTION_CODE)->id.']"', false);

    $this->actingAs($participant)->post(route('portal.program.submit', $session), [
        'respondent_name' => 'Peserta Level Satu', 'institution' => 'LKPP', 'has_issue' => '0',
        'answers' => [$failedOnly->id => '1'] + levelOneAnswers('Ya'),
    ])->assertSessionHasNoErrors();

    expect(SurveySubmission::query()->count())->toBe(1)
        ->and(SurveyAnswer::query()->where('survey_question_id', $failedOnly->id)->exists())->toBeFalse()
        ->and(SurveyAnswer::query()->count())->toBe(34);
});

test('a participant who failed must answer the questions for participants who failed', function (): void {
    $session = levelOneSession();
    $participant = levelOneParticipant($session);
    $questions = levelOneQuestions('peserta');
    $conditionalIds = array_keys(ConditionalQuestion::conditions($questions));

    $this->actingAs($participant)->post(route('portal.program.submit', $session), [
        'respondent_name' => 'Peserta Level Satu', 'institution' => 'LKPP', 'has_issue' => '0',
        'answers' => levelOneAnswers('Tidak'),
    ])->assertSessionHasErrors(array_map(fn (int $id): string => "answers.{$id}", $conditionalIds));

    expect($conditionalIds)->toHaveCount(7)
        ->and(SurveySubmission::query()->count())->toBe(0);
});

test('portal answers are scored per cluster in the Level 1 report', function (): void {
    $session = levelOneSession();
    $participant = levelOneParticipant($session);
    $this->actingAs($participant)->post(route('portal.program.submit', $session), [
        'respondent_name' => 'Peserta Level Satu', 'institution' => 'LKPP', 'has_issue' => '0',
        'answers' => levelOneAnswers('Ya'),
    ])->assertSessionHasNoErrors();

    $report = (new SurveyReportAnalytics('peserta', [
        'mode' => 'all', 'levels' => [(string) $session->questionnaire_level_id], 'programs' => [], 'from' => null, 'to' => null,
    ]))->build();
    $clusters = collect($report['sections'])->pluck('index', 'title');

    expect($report['section_cluster_scheme'])->toBe('level_1_peserta')
        ->and($clusters['Level-1'])->toBe(100.0)
        ->and($clusters['Pedoman/Tata Usaha'])->toBe(100.0)
        // Enam dari tujuh butir pengawas sesuai harapan; "memainkan gadget" dijawab "Iya".
        ->and(round($clusters['Pengawas Ujian'], 1))->toBe(85.7);
});

test('a Google Form export of the participant questionnaire maps every question to the template', function (): void {
    $headers = [];
    foreach (LevelOneForms::definitions()['peserta']['sections'] as $section) {
        foreach ($section['questions'] as $question) {
            $headers[] = $question['label'];
        }
    }

    $targets = collect(SurveyResultImportService::buildMapping($headers, levelOneVersion('peserta'), 'peserta'))->pluck('target', 'source');

    expect($targets)->toHaveCount(41)
        ->and($targets->unique())->toHaveCount(41)
        ->and($targets->reject(fn (?string $target): bool => str_starts_with((string) $target, 'question:'))->all())->toBe([]);
});

test('conditions still apply and editor grid text becomes grid rows after a new version is saved', function (): void {
    $form = SurveyForm::query()->where('code', LevelOneTemplateSeeder::formCode('peserta'))->sole();
    $sections = SurveyFormBuilder::loadSections($form);
    $sections[0]['questions'][] = [
        'label' => 'Penilaian layanan', 'type' => 'multiple_grid', 'is_required' => true, 'cluster_id' => null,
        'config' => ['grid_rows_text' => "Pelayanan\nKetepatan waktu\n", 'grid_columns_text' => "Baik\nCukup"],
    ];

    $draft = SurveyFormBuilder::saveSections($form, $sections);
    $questions = $draft->sections->flatMap->questions->values();
    $grid = $questions->first(fn (SurveyQuestion $question): bool => $question->type === 'multiple_grid');
    $reloadedGrid = collect(SurveyFormBuilder::loadSections($form, $draft)[0]['questions'])->firstWhere('type', 'multiple_grid');

    expect($draft->version)->toBe(2)
        ->and(array_column($grid->config['grid_rows'], 'label'))->toBe(['Pelayanan', 'Ketepatan waktu'])
        ->and($reloadedGrid['config']['grid_rows_text'])->toBe("Pelayanan\nKetepatan waktu")
        ->and($grid->config)->not->toHaveKey('grid_rows_text')
        ->and(ConditionalQuestion::conditions($questions))->toHaveCount(7);
});

test('a condition is ignored when its source question no longer exists', function (): void {
    $questions = levelOneQuestions('peserta');
    $withoutSource = $questions->reject(fn (SurveyQuestion $question): bool => $question->code === LevelOneForms::PASSED_QUESTION_CODE)->values();

    expect(ConditionalQuestion::visible($questions, []))->toHaveCount(34)
        ->and(ConditionalQuestion::visible($withoutSource, []))->toHaveCount(40);
});
