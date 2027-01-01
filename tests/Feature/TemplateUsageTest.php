<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyForms\Pages\CreateSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\EditSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\ImportSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\ListSurveyForms;
use App\Filament\Resources\SurveySubmissions\Pages\ImportSurveyResults;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Models\User;
use App\Services\SurveyFormBuilder;
use App\Services\SurveyResultImportService;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['level_1' => 'Level 1', 'non_level_1' => 'Non Level 1'] as $code => $name) {
        QuestionnaireLevel::query()->firstOrCreate(['code' => $code], ['name' => $name, 'sort_order' => 1, 'is_active' => true]);
    }
});

function usageLevelId(string $code): int
{
    return (int) QuestionnaireLevel::query()->where('code', $code)->value('id');
}

/**
 * @param  list<string>|null  $tukTypes
 */
function usageTemplate(string $name, ?array $tukTypes = null, string $level = 'level_1', bool $published = true): SurveyForm
{
    $form = SurveyForm::query()->create([
        'code' => str($name)->slug()->upper()->toString(), 'name' => $name, 'audience' => 'peserta', 'is_active' => true,
        'questionnaire_level_id' => usageLevelId($level), 'tuk_types' => $tukTypes,
    ]);
    SurveyFormBuilder::saveSections($form, usageSections());
    if ($published) {
        SurveyFormBuilder::publishVersion($form, 'Tayang');
    }

    return $form;
}

function usageSections(): array
{
    return [['title' => 'Umum', 'questions' => [['label' => 'Bagaimana ujiannya?', 'type' => 'text', 'is_required' => true]]]];
}

function usageSession(?string $tuk, string $level = 'level_1'): AssessmentSession
{
    return AssessmentSession::query()->create([
        'name' => 'Ujian '.$tuk, 'delivery_mode' => $tuk, 'status' => 'open', 'questionnaire_level_id' => usageLevelId($level),
    ]);
}

function usageAdmin(): User
{
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->forceFill(['terms_accepted_at' => now()])->save();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    return $admin;
}

test('a session uses the template for its tuk type, whatever the template is called', function (string $tuk, string $expected): void {
    usageTemplate('Kuesioner Online', ['tuk_mandiri']);
    usageTemplate('Kuesioner Onsite', ['tuk_sewaktu_tersebar']);
    usageTemplate('Kuesioner Umum');

    expect(usageSession($tuk)->resolveActiveFormVersion('peserta')->form->name)->toBe($expected);
})->with([
    ['tuk_mandiri', 'Kuesioner Online'],
    ['tuk_sewaktu_tersebar', 'Kuesioner Onsite'],
    ['tuk_sewaktu_terpusat', 'Kuesioner Umum'],
    'old online' => ['online', 'Kuesioner Onsite'],
    'old onsite' => ['ujian_daerah', 'Kuesioner Online'],
]);

test('templates of another level are not used', function (): void {
    usageTemplate('Level Satu');
    usageTemplate('Non Level Satu', ['tuk_mandiri'], 'non_level_1');

    expect(usageSession('tuk_mandiri')->resolveActiveFormVersion('peserta')->form->name)->toBe('Level Satu')
        ->and(usageSession('tuk_mandiri', 'non_level_1')->resolveActiveFormVersion('peserta')->form->name)->toBe('Non Level Satu')
        ->and(usageSession('tuk_sewaktu_tersebar', 'non_level_1')->resolveActiveFormVersion('peserta')->form->name)->toBe('Non Level Satu');
});

test('an unpublished template does not replace the published one', function (): void {
    usageTemplate('Sudah Tayang');
    usageTemplate('Masih Draf', ['tuk_mandiri'], published: false);

    expect(usageSession('tuk_mandiri')->resolveActiveFormVersion('peserta')->form->name)->toBe('Sudah Tayang');
});

test('the builder saves the level and tuk types', function (array $tukTypes, ?array $stored): void {
    $this->actingAs(usageAdmin())->post(route('admin.survey-forms.store'), [
        'name' => 'Template Baru', 'audience' => 'peserta', 'sections' => json_encode(usageSections()),
        'questionnaire_level_id' => usageLevelId('non_level_1'), 'tuk_types' => ['', ...$tukTypes],
    ])->assertSessionHasNoErrors();

    expect(SurveyForm::query()->sole())->tuk_types->toBe($stored)->levelCode()->toBe('non_level_1');
})->with([
    'one type' => [['tuk_mandiri'], ['tuk_mandiri']],
    'every type is general' => [['tuk_mandiri', 'tuk_sewaktu_terpusat', 'tuk_sewaktu_tersebar'], null],
]);

test('the builder rejects a missing tuk type and a cluster of another level', function (): void {
    $scheme = SurveyClusterScheme::factory()->create(['audience' => 'peserta', 'questionnaire_level_id' => usageLevelId('level_1')]);
    $payload = ['name' => 'Template', 'audience' => 'peserta', 'sections' => json_encode(usageSections()), 'questionnaire_level_id' => usageLevelId('non_level_1')];
    $this->actingAs(usageAdmin());

    $this->post(route('admin.survey-forms.store'), [...$payload, 'tuk_types' => ['']])->assertSessionHasErrors('tuk_types');
    $this->post(route('admin.survey-forms.store'), [...$payload, 'survey_cluster_scheme_id' => $scheme->id])->assertSessionHasErrors('survey_cluster_scheme_id');

    expect(SurveyForm::query()->count())->toBe(0);
});

test('a template for one session drops its own level and tuk types', function (): void {
    $template = usageTemplate('Template', ['tuk_mandiri']);
    $session = usageSession('tuk_sewaktu_terpusat');

    $this->actingAs(usageAdmin())->put(route('admin.survey-forms.update', $template), [
        'name' => 'Template', 'audience' => 'peserta', 'sections' => json_encode(usageSections()), 'assessment_session_id' => $session->id,
    ])->assertSessionHasNoErrors();

    expect($template->refresh())->tuk_types->toBeNull()->questionnaire_level_id->toBeNull()
        ->and($template->usageLabel())->toBe('Khusus '.$session->name);
});

test('the create, list, and import pages offer the same tuk types', function (): void {
    $mandiri = usageTemplate('Khusus Mandiri', ['tuk_mandiri']);
    $tersebar = usageTemplate('Khusus Tersebar', ['tuk_sewaktu_tersebar']);
    $general = usageTemplate('Umum');
    $this->actingAs(usageAdmin());

    Livewire::test(CreateSurveyForm::class)->assertOk()->assertSee('TUK Sewaktu Tersebar')->assertSee('Non Level 1');
    Livewire::test(ImportSurveyForm::class)->assertFormFieldExists('questionnaire_level_id')
        ->assertFormSet(['tuk_types' => ['tuk_mandiri', 'tuk_sewaktu_terpusat', 'tuk_sewaktu_tersebar']]);
    Livewire::test(ListSurveyForms::class)->filterTable('tuk_types', 'tuk_mandiri')
        ->assertCanSeeTableRecords([$mandiri, $general])->assertCanNotSeeTableRecords([$tersebar]);
    Livewire::test(ImportSurveyResults::class)
        ->fillForm(['target_form_id' => $mandiri->id, 'delivery_mode' => 'tuk_sewaktu_tersebar'])
        ->assertFormSet(['target_form_id' => null])
        ->assertFormFieldExists('target_form_id', fn ($field): bool => array_keys($field->getOptions()) === [$tersebar->id, $general->id]);
});

test('imported results keep the chosen tuk type for new sessions and respect existing ones', function (): void {
    $existing = usageSession('tuk_mandiri');
    $options = ['delivery_mode' => 'tuk_sewaktu_terpusat'];

    $newId = SurveyResultImportService::resolveOrCreateSessionForExamEvent('Lembaga Baru', [], $options);
    $matchedId = SurveyResultImportService::resolveOrCreateSessionForExamEvent($existing->name, [], $options);

    expect(AssessmentSession::query()->find($newId)->delivery_mode)->toBe('tuk_sewaktu_terpusat')
        ->and($matchedId)->toBe($existing->id)
        ->and($existing->refresh()->delivery_mode)->toBe('tuk_mandiri');
});

test('the template editor names the template and explains where changes are saved', function (): void {
    Gate::before(fn (): bool => true);
    $this->actingAs(UserFactory::new()->create(['account_status' => 'approved']));
    $form = SurveyForm::query()->create(['code' => 'EDITOR', 'name' => 'Kuesioner Editor', 'audience' => 'peserta', 'is_active' => true]);
    $version = $form->versions()->create(['version' => 1, 'status' => 'draft']);

    Livewire::test(EditSurveyForm::class, ['record' => $form])->assertOk()
        ->assertSee(['Kuesioner Editor', 'Template ini belum tayang.', 'Ubah pengaturan', 'Simpan draf']);

    $version->update(['status' => 'published']);
    Livewire::test(EditSurveyForm::class, ['record' => $form])->assertOk()
        ->assertSee(['Versi 1 sedang tayang.', 'Disimpan sebagai draf versi 2.']);
});

test('the editor shows the saved settings as the selected choices', function (): void {
    $form = usageTemplate('Kuesioner Terpilih', ['tuk_mandiri'], 'non_level_1');
    $session = usageSession('tuk_mandiri');
    $chosen = function (string $html): array {
        $document = new DOMDocument;
        @$document->loadHTML($html);
        $nodes = (new DOMXPath($document))->query('//*[@id="kbSettings"]//input[@checked] | //*[@id="kbProgram"]/option[@selected]');

        return array_map(fn (DOMElement $node): string => $node->getAttribute('value'), iterator_to_array($nodes, false));
    };
    $this->actingAs(usageAdmin());

    $html = $this->get(EditSurveyForm::getUrl(['record' => $form]))->assertOk()->getContent();
    expect($chosen($html))->toBe(['peserta', 'usage', (string) usageLevelId('non_level_1'), 'tuk_mandiri']);

    $form->update(['assessment_session_id' => $session->id]);
    $html = $this->get(EditSurveyForm::getUrl(['record' => $form]))->assertOk()->getContent();
    expect($chosen($html))->toContain('program', (string) $session->id)->not->toContain('usage');
});
