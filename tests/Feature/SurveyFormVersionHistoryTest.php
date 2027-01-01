<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyForms\Pages\EditSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\ViewSurveyForm;
use App\Models\SurveyForm;
use App\Services\SurveyFormBuilder;
use App\Support\ConditionalQuestion;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/**
 * Tiap daftar judul pertanyaan menjadi satu versi yang diterbitkan.
 *
 * @param  list<list<string>>  $labelsPerVersion
 */
function createVersionedTemplate(string $code, array $labelsPerVersion): SurveyForm
{
    $form = SurveyForm::create(['code' => $code, 'name' => "Template {$code}", 'audience' => 'peserta', 'is_active' => true]);

    foreach ($labelsPerVersion as $labels) {
        SurveyFormBuilder::saveSections($form, [[
            'title' => 'Bagian Utama',
            'questions' => array_map(fn (string $label): array => ['label' => $label, 'type' => 'textarea', 'is_required' => false], $labels),
        ]], true);
        SurveyFormBuilder::publishVersion($form, 'Alasan versi '.$form->versions()->max('version'));
    }

    return $form;
}

beforeEach(function (): void {
    $this->manager = UserFactory::new()->create(['account_status' => 'approved']);
    $this->manager->givePermissionTo(
        Permission::findOrCreate('ViewAny:SurveyForm', 'web'),
        Permission::findOrCreate('View:SurveyForm', 'web'),
        Permission::findOrCreate('Update:SurveyForm', 'web'),
    );
});

test('any two versions of a template can be compared', function (string $page): void {
    $form = createVersionedTemplate('A', [['Materi jelas?'], ['Materi jelas?', 'Ruang nyaman?'], ['Materi jelas?', 'Ruang nyaman?', 'Saran Anda?']]);
    $versionIds = $form->versions()->orderBy('version')->pluck('id');

    $component = Livewire::actingAs($this->manager)
        ->test($page, ['record' => $form->getKey()])
        ->assertSee('Riwayat versi')
        ->call('compareFormVersions', $versionIds[0], $versionIds[2]);

    $diff = $component->effects['returns'][0];

    expect($diff['previous_version'])->toBe(1)
        ->and($diff['current_version'])->toBe(3)
        ->and(array_column($diff['added_questions'], 'label'))->toBe(['Ruang nyaman?', 'Saran Anda?'])
        ->and($diff['removed_questions'])->toBeEmpty();
})->with(['detail page' => ViewSurveyForm::class, 'edit page' => EditSurveyForm::class]);

test('versions of another template cannot be compared', function (): void {
    $form = createVersionedTemplate('A', [['Materi jelas?']]);
    $otherForm = createVersionedTemplate('B', [['Pertanyaan rahasia?']]);

    Livewire::actingAs($this->manager)
        ->test(ViewSurveyForm::class, ['record' => $form->getKey()])
        ->call('compareFormVersions', $form->versions()->value('id'), $otherForm->versions()->value('id'))
        ->assertNotFound();
});

test('renaming a section does not report its questions as moved', function (): void {
    $form = createVersionedTemplate('A', [['Materi jelas?', 'Ruang nyaman?']]);
    $published = $form->versions()->firstOrFail();

    $sections = SurveyFormBuilder::loadSections($form);
    $sections[0]['title'] = 'Bagian Pembuka';
    $draft = SurveyFormBuilder::saveSections($form, $sections);

    $diff = SurveyFormBuilder::compareVersions($published->fresh(), $draft->fresh());

    expect($diff['counts']['modified_sections'])->toBe(1)
        ->and($diff['counts']['modified_questions'])->toBe(0);
});

test('a question moved to another section of a draft keeps its identity, options, and condition', function (): void {
    $form = SurveyForm::create(['code' => 'PINDAH', 'name' => 'Template pindah', 'audience' => 'peserta', 'is_active' => true]);
    SurveyFormBuilder::saveSections($form, [
        ['title' => 'Satu', 'questions' => [
            ['label' => 'Ada masalah?', 'type' => 'radio', 'code' => 'Q-A', 'options' => [['label' => 'Iya'], ['label' => 'Tidak']]],
            ['label' => 'Ruang nyaman?', 'type' => 'textarea', 'code' => 'Q-B'],
        ]],
        ['title' => 'Dua', 'questions' => [
            ['label' => 'Jelaskan', 'type' => 'textarea', 'code' => 'Q-C', 'config' => ['show_if_question' => 'Q-A', 'show_if_answer' => 'Iya']],
        ]],
    ]);

    $sections = SurveyFormBuilder::loadSections($form);
    array_unshift($sections[1]['questions'], array_shift($sections[0]['questions']));
    $version = SurveyFormBuilder::saveSections($form, $sections);
    $questions = $version->sections->sortBy('sort_order')->map(fn ($section) => $section->questions->sortBy('sort_order')->pluck('code')->all());

    expect($form->versions()->count())->toBe(1)
        ->and($questions->values()->all())->toBe([['Q-B'], ['Q-A', 'Q-C']]);

    $all = $version->sections->flatMap->questions;
    expect($all->firstWhere('code', 'Q-A')->options->pluck('label')->all())->toBe(['Iya', 'Tidak'])
        ->and(ConditionalQuestion::conditions($all))->toHaveKey($all->firstWhere('code', 'Q-C')->id);
});
