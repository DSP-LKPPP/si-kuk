<?php

declare(strict_types=1);

use App\Enums\Assessment\TukType;
use App\Filament\Pages\QuestionnaireReport;
use App\Filament\Resources\AssessmentSessions\Pages\CreateAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\ListAssessmentSessions;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\SurveyReportAnalytics;
use App\Services\SurveySubmissionService;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
});

function tukSession(string $deliveryMode, array $overrides = []): AssessmentSession
{
    $type = QuestionnaireType::query()->firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::query()->firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);

    return AssessmentSession::query()->create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => 'Jadwal '.$deliveryMode,
        'delivery_mode' => $deliveryMode,
        'status' => 'open',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
        ...$overrides,
    ]);
}

function tukAdmin(): User
{
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    return $admin;
}

test('every tuk type is filled by all three respondents and keeps its location', function (TukType $type): void {
    $session = tukSession($type->value, ['location' => 'Lab Komputer']);

    expect($session->allowedAudiences())->toBe(['peserta', 'pelaksana', 'pengawas'])
        ->and($session->location)->toBe('Lab Komputer')
        ->and($session->tukLabel())->toBe($type->getLabel());
})->with(TukType::cases());

test('old online sessions stay limited to participants', function (): void {
    expect(tukSession('online')->allowedAudiences())->toBe(['peserta']);
});

test('only the dispersed tuk uses the online participant template', function (string $deliveryMode, string $templateCode): void {
    $version = app(SurveySubmissionService::class)->resolveOrCreateFormVersion(tukSession($deliveryMode), 'peserta');

    expect($version->form->code)->toStartWith($templateCode);
})->with([
    ['tuk_sewaktu_tersebar', 'TPL-PESERTA-ONLINE'],
    ['tuk_sewaktu_terpusat', 'TPL-PESERTA-DAERAH'],
    ['tuk_mandiri', 'TPL-PESERTA-DAERAH'],
]);

test('a new schedule requires a tuk type and rejects the old modes', function (?string $deliveryMode): void {
    Livewire::actingAs(tukAdmin())
        ->test(CreateAssessmentSession::class)
        ->fillForm(['name' => 'Jadwal Baru', 'delivery_mode' => $deliveryMode])
        ->call('create')
        ->assertHasFormErrors(['delivery_mode']);
})->with(['empty' => [null], 'old online' => ['online'], 'old onsite' => ['ujian_daerah']]);

test('an old schedule can still be saved without choosing a tuk type', function (): void {
    $session = tukSession('ujian_daerah');

    Livewire::actingAs(tukAdmin())
        ->test(EditAssessmentSession::class, ['record' => $session->id])
        ->fillForm(['name' => 'Jadwal Lama Diubah'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($session->refresh()->only(['name', 'delivery_mode']))->toBe(['name' => 'Jadwal Lama Diubah', 'delivery_mode' => 'ujian_daerah']);
});

test('reports separate each tuk type from old data', function (string $mode, int $expectedResponses): void {
    $form = SurveyForm::query()->create(['code' => 'TUK-REPORT', 'name' => 'Template', 'audience' => 'peserta', 'is_active' => true]);
    $version = SurveyFormVersion::query()->create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published']);

    foreach (['tuk_mandiri' => 1, 'tuk_sewaktu_tersebar' => 2, 'online' => 3] as $deliveryMode => $responses) {
        $session = tukSession($deliveryMode);
        foreach (range(1, $responses) as $number) {
            SurveySubmission::query()->create([
                'survey_form_version_id' => $version->id, 'assessment_session_id' => $session->id,
                'respondent_type' => 'peserta', 'respondent_name' => "Peserta {$number}", 'status' => 'submitted',
                'location' => $deliveryMode === 'tuk_mandiri' ? 'Lab' : 'Online', 'submitted_at' => now(),
            ]);
        }
    }

    $report = (new SurveyReportAnalytics('peserta', ['mode' => $mode, 'level_code' => 'level_1', 'from' => null, 'to' => null]))->build();

    expect($report['kpis']['responses'])->toBe($expectedResponses);
})->with([
    'all' => ['all', 6],
    'mandiri' => ['tuk_mandiri', 1],
    'tersebar' => ['tuk_sewaktu_tersebar', 2],
    'old online' => ['online', 3],
]);

test('tuk type filters only offer the three metabase tuk types', function (): void {
    $admin = User::create(['name' => 'Admin TUK', 'email' => 'admin.tuk@example.com', 'password' => 'password123', 'account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $admin->givePermissionTo(Permission::findOrCreate('ViewAny:AssessmentSession', 'web'));
    $tukTypes = ['tuk_mandiri', 'tuk_sewaktu_terpusat', 'tuk_sewaktu_tersebar'];

    $table = Livewire::actingAs($admin)->test(ListAssessmentSessions::class)->instance()->getTable();
    $report = Livewire::actingAs($admin)->withQueryParams(['kuesioner' => 'level_1', 'mode' => 'online'])->test(QuestionnaireReport::class);

    expect(array_keys($table->getFilter('delivery_mode')->getOptions()))->toBe($tukTypes)
        ->and(array_keys($report->instance()->modeOptions()))->toBe(['all', ...$tukTypes])
        ->and($report->get('mode'))->toBe('all');
});
