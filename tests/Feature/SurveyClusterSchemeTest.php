<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyClusterSchemes\Pages\CreateSurveyClusterScheme;
use App\Filament\Resources\SurveyClusterSchemes\Pages\EditSurveyClusterScheme;
use App\Filament\Resources\SurveyClusterSchemes\Pages\ListSurveyClusterSchemes;
use App\Filament\Resources\SurveyClusterSchemes\Pages\ViewSurveyClusterScheme;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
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
use App\Services\SurveyFormBuilder;
use App\Services\SurveyFormImportService;
use App\Services\SurveyReportAnalytics;
use App\Support\YesNoAnswer;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function clusterTemplateManager(): User
{
    Role::findOrCreate('admin', 'web');

    $manager = User::create([
        'name' => 'Pengelola Kluster',
        'email' => 'pengelola.kluster@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $manager->assignRole('admin');
    $manager->givePermissionTo(
        Permission::findOrCreate('ViewAny:SurveyForm', 'web'),
        Permission::findOrCreate('View:SurveyForm', 'web'),
        Permission::findOrCreate('Update:SurveyForm', 'web'),
    );

    return $manager;
}

function schemeCluster(string $schemeCode, string $clusterCode): SurveyCluster
{
    return SurveyCluster::query()
        ->whereHas('scheme', fn ($query) => $query->where('code', $schemeCode))
        ->where('code', $clusterCode)
        ->sole();
}

/**
 * @return array{form: SurveyForm, version: SurveyFormVersion, question: SurveyQuestion}
 */
function publishedPukTemplate(string $questionLabel): array
{
    $form = SurveyForm::create([
        'code' => 'FRM-PUK-DINAMIS',
        'name' => 'PUK Level 1',
        'audience' => 'pelaksana',
        'is_active' => true,
        'survey_cluster_scheme_id' => SurveyClusterScheme::query()->where('code', 'level_1_pelaksana')->value('id'),
    ]);
    $version = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now()]);
    $section = SurveySection::create(['survey_form_version_id' => $version->id, 'code' => 'SEC-1', 'title' => 'Pendapat', 'sort_order' => 1]);
    $question = SurveyQuestion::create([
        'survey_section_id' => $section->id,
        'code' => 'Q-1',
        'type' => 'linear_scale',
        'label' => $questionLabel,
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
        'config' => ['scale_min' => 1, 'scale_max' => 5],
    ]);

    return compact('form', 'version', 'question');
}

test('the level 1 cluster schemes are installed with their clusters', function (): void {
    $levelOneId = QuestionnaireLevel::query()->where('code', 'level_1')->value('id');
    $schemes = SurveyClusterScheme::query()->where('code', 'like', 'level_1_%')->with('clusters')->get()->keyBy('code');

    expect($schemes->keys()->sort()->values()->all())->toBe(['level_1_pelaksana', 'level_1_pengawas', 'level_1_peserta'])
        ->and($schemes['level_1_pelaksana']->questionnaire_level_id)->toBe($levelOneId)
        ->and($schemes['level_1_pelaksana']->clusters->pluck('name')->all())->toBe(['Pengawas Ujian', 'Tata Kelola', 'Sistem'])
        ->and($schemes['level_1_peserta']->clusters)->toHaveCount(6)
        ->and($schemes['level_1_peserta']->scale_max)->toBe(4)
        ->and($schemes['level_1_peserta']->numbering)->toBe(SurveyClusterScheme::NUMBERING_SECTION)
        ->and($schemes['level_1_pengawas']->reportMeta()['sheet'])->toBe('PENGAWAS');
});

test('a new question placed in a cluster from the template editor is versioned and counted in the report', function (): void {
    $newQuestion = 'Kebersihan ruang ujian terjaga selama pelaksanaan';
    ['form' => $form, 'question' => $question] = publishedPukTemplate($newQuestion);
    $tataKelola = schemeCluster('level_1_pelaksana', 'tata_kelola');
    $manager = clusterTemplateManager();

    $sections = SurveyFormBuilder::loadSections($form);
    expect($sections[0]['questions'][0]['cluster_id'])->toBeNull();

    $sections[0]['questions'][0]['cluster_id'] = $tataKelola->id;
    $sections[0]['questions'][0]['config'] += [SurveyCluster::CONFIG_ITEM => '15', SurveyCluster::CONFIG_ORDER => '15'];

    $this->actingAs($manager)
        ->put(route('admin.survey-forms.update', $form), [
            'name' => $form->name,
            'audience' => 'pelaksana',
            'survey_cluster_scheme_id' => $form->survey_cluster_scheme_id,
            'sections' => json_encode($sections),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $draft = $form->versions()->orderByDesc('version')->first();
    $draftQuestion = $draft->sections()->first()->questions()->first();

    expect($draft->version)->toBe(2)
        ->and($draft->status)->toBe('draft')
        ->and($draftQuestion->survey_cluster_id)->toBe($tataKelola->id)
        ->and($draftQuestion->config[SurveyCluster::CONFIG_ITEM])->toBe('15')
        ->and($draftQuestion->config[SurveyCluster::CONFIG_ORDER])->toBe(15)
        ->and($question->fresh()->survey_cluster_id)->toBeNull()
        ->and(collect(SurveyFormBuilder::compareVersions($form->versions()->where('version', 1)->first(), $draft)['modified_questions'])->flatten()->implode(' '))
        ->toContain('Kluster laporan diubah');

    SurveyFormBuilder::publishVersion($form->fresh(), 'Menambahkan kluster pertanyaan kebersihan.', $manager->id);

    $session = AssessmentSession::create([
        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', 'level_1')->value('id'),
        'name' => 'PUK Level 1 Dinamis', 'delivery_mode' => 'ujian_daerah', 'status' => 'open',
        'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);
    foreach ([5, 4] as $index => $score) {
        $submission = SurveySubmission::create([
            'survey_form_version_id' => $draft->id, 'assessment_session_id' => $session->id,
            'respondent_type' => 'pelaksana', 'respondent_name' => 'PUK '.$index, 'status' => 'submitted',
            'completion_percentage' => 100, 'submitted_at' => now(),
        ]);
        SurveyAnswer::create(['survey_submission_id' => $submission->id, 'survey_question_id' => $draftQuestion->id, 'value_number' => $score]);
    }

    $report = (new SurveyReportAnalytics('pelaksana', [
        'mode' => 'all', 'levels' => [], 'level' => 'all',
        'programs' => [], 'program' => 'all', 'from' => null, 'to' => null,
    ]))->build();

    expect($report['section_grouping'])->toBe('cluster')
        ->and($report['section_cluster_scheme'])->toBe('level_1_pelaksana')
        ->and(array_column($report['sections'], 'title'))->toBe(['Tata Kelola'])
        ->and($report['sections'][0]['questions'][0]['label'])->toBe('15. '.$newQuestion)
        ->and($report['sections'][0]['index'])->toBe(90.0)
        ->and($report['level_one_detail']['tables'][0]['rows'][0]['number'])->toBe('15');
});

test('the cluster scheme of a template must be for the same respondent type', function (): void {
    ['form' => $form] = publishedPukTemplate('Pertanyaan apa saja');
    $manager = clusterTemplateManager();

    $this->actingAs($manager)
        ->get(SurveyFormResource::getUrl('edit', ['record' => $form]))
        ->assertOk()
        ->assertSee('Kluster pertanyaan')
        ->assertSee('Level 1 – Penyelenggara (PUK)')
        ->assertSee('Pakai semua saran kluster');

    $this->actingAs($manager)
        ->put(route('admin.survey-forms.update', $form), [
            'name' => $form->name,
            'audience' => 'pelaksana',
            'survey_cluster_scheme_id' => SurveyClusterScheme::query()->where('code', 'level_1_pengawas')->value('id'),
            'sections' => json_encode(SurveyFormBuilder::loadSections($form)),
        ])
        ->assertSessionHasErrors('survey_cluster_scheme_id');
});

test('clusters chosen by managers are learned and suggested for similar questions', function (): void {
    $newQuestion = 'Kebersihan ruang ujian terjaga selama pelaksanaan';
    ['question' => $question] = publishedPukTemplate($newQuestion);
    $tataKelola = schemeCluster('level_1_pelaksana', 'tata_kelola');
    $question->update(['survey_cluster_id' => $tataKelola->id, 'config' => $question->config + [SurveyCluster::CONFIG_ITEM => '15']]);

    $imported = SurveyFormImportService::createFormFromImport([
        'name' => 'PUK Level 1 Baru',
        'audience' => 'pelaksana',
        'section_title' => 'Pendapat',
        'questions' => [
            ['label' => 'Kebersihan ruang ujian terjaga selama pelaksanaan.', 'type' => 'linear_scale', 'config' => ['scale_min' => 1, 'scale_max' => 5]],
            ['label' => 'Informasi mengenai Uji Kompetensi Level-1 PBJ mudah ditemukan dan dipahami', 'type' => 'linear_scale', 'config' => ['scale_min' => 1, 'scale_max' => 5]],
            ['label' => 'Pertanyaan yang belum pernah ada sebelumnya', 'type' => 'linear_scale', 'config' => ['scale_min' => 1, 'scale_max' => 5]],
        ],
    ]);

    $questions = SurveyQuestion::query()
        ->whereHas('section.formVersion', fn ($query) => $query->where('survey_form_id', $imported->id))
        ->orderBy('sort_order')
        ->get()
        ->keyBy(fn (SurveyQuestion $q): string => strip_tags($q->label));

    expect($imported->fresh()->clusterScheme->code)->toBe('level_1_pelaksana')
        ->and($questions['Kebersihan ruang ujian terjaga selama pelaksanaan.']->survey_cluster_id)->toBe($tataKelola->id)
        ->and($questions['Kebersihan ruang ujian terjaga selama pelaksanaan.']->config[SurveyCluster::CONFIG_ITEM])->toBe('15')
        ->and($questions['Informasi mengenai Uji Kompetensi Level-1 PBJ mudah ditemukan dan dipahami']->survey_cluster_id)->toBe($tataKelola->id)
        ->and($questions['Informasi mengenai Uji Kompetensi Level-1 PBJ mudah ditemukan dan dipahami']->config[SurveyCluster::CONFIG_ITEM])->toBe('8')
        ->and($questions['Pertanyaan yang belum pernah ada sebelumnya']->survey_cluster_id)->toBeNull();

    // Pilihan "tanpa kluster" dari editor tetap dihormati, dan saran ditampilkan sebagai tombol.
    $sections = SurveyFormBuilder::loadSections($imported);
    $sections[0]['questions'][0]['cluster_id'] = null;
    SurveyFormBuilder::saveSections($imported->fresh(), $sections);
    $suggested = SurveyFormBuilder::withClusterSuggestions($imported->fresh(), SurveyFormBuilder::loadSections($imported->fresh()));

    expect($suggested[0]['questions'][0]['cluster_id'])->toBeNull()
        ->and($suggested[0]['questions'][0]['suggested_cluster']['cluster_id'])->toBe($tataKelola->id)
        ->and($suggested[0]['questions'][0]['suggested_cluster']['cluster_name'])->toBe('Tata Kelola')
        ->and(SurveyFormBuilder::unclusteredQuestionCount($imported->fresh(), $imported->versions()->first()))->toBe(2);
});

test('the structure sheet cluster columns place imported questions into clusters', function (): void {
    Storage::fake('local');
    Storage::disk('local')->makeDirectory('survey-imports');
    $path = Storage::disk('local')->path('survey-imports/pengawas.xlsx');

    $writer = new Writer;
    $writer->openToFile($path);
    $writer->getCurrentSheet()->setName('Form Responses 1');
    $writer->addRow(Row::fromValues(['Timestamp', 'Ruang ujian memiliki CCTV aktif', 'Terdapat peserta yang membawa joki']));
    $writer->addNewSheetAndMakeItCurrent()->setName(SurveyFormImportService::STRUCTURE_SHEET);
    $writer->addRow(Row::fromValues(['Kolom', 'Bagian', 'Jenis', 'Wajib', 'Pilihan', 'Kluster', 'No. Butir', 'Cara Hitung', 'Jawaban Diharapkan']));
    $writer->addRow(Row::fromValues(['Timestamp', '-', 'Otomatis Google Form', 'Ya', '', '', '', '', '']));
    $writer->addRow(Row::fromValues(['Ruang ujian memiliki CCTV aktif', 'Evaluasi', 'Pilihan ganda', 'Ya', 'Ya | Tidak', 'Pelaksana Uji Kompetensi', '12', 'Ya/Tidak', 'Ya']));
    $writer->addRow(Row::fromValues(['Terdapat peserta yang membawa joki', 'Evaluasi', 'Pilihan ganda', 'Ya', 'Ya | Tidak', 'level_1', '13', 'Ya/Tidak', 'Tidak']));
    $writer->close();

    $inspection = SurveyFormImportService::inspect('survey-imports/pengawas.xlsx');
    $questions = collect($inspection['questions'])->where('include', true)->values();

    expect($questions->pluck('cluster')->all())->toBe(['Pelaksana Uji Kompetensi', 'level_1'])
        ->and($questions[1]['config'][SurveyCluster::CONFIG_EXPECTED])->toBe(YesNoAnswer::NO);

    $form = SurveyFormImportService::createFormFromImport([
        'name' => 'Pengawas Level 1',
        'audience' => 'pengawas',
        'questions' => $questions->all(),
    ]);

    $saved = SurveyQuestion::query()
        ->whereHas('section.formVersion', fn ($query) => $query->where('survey_form_id', $form->id))
        ->orderBy('sort_order')
        ->get();

    expect($form->fresh()->clusterScheme->code)->toBe('level_1_pengawas')
        ->and($saved->pluck('survey_cluster_id')->all())->toBe([
            schemeCluster('level_1_pengawas', 'pelaksana')->id,
            schemeCluster('level_1_pengawas', 'level_1')->id,
        ])
        ->and($saved[0]->config[SurveyCluster::CONFIG_ITEM])->toBe('12')
        ->and($saved[1]->config[SurveyCluster::CONFIG_SCORING])->toBe(SurveyCluster::SCORING_YES_NO)
        ->and($saved[1]->config[SurveyCluster::CONFIG_EXPECTED])->toBe(YesNoAnswer::NO);
});

test('managers can list and edit cluster schemes without losing the reference catalog', function (): void {
    Gate::before(fn (): bool => true);
    $manager = clusterTemplateManager();
    $scheme = SurveyClusterScheme::query()->where('code', 'level_1_peserta')->sole();
    $catalogSize = count($scheme->catalog());

    Livewire::actingAs($manager)
        ->test(ListSurveyClusterSchemes::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$scheme]);

    Livewire::actingAs($manager)
        ->test(EditSurveyClusterScheme::class, ['record' => $scheme->getRouteKey()])
        ->fillForm(['name' => 'Level 1 – Peserta (revisi)', 'settings.report.sheet' => 'PESERTA 2027'])
        ->call('save')
        ->assertHasNoFormErrors();

    $scheme->refresh();

    expect($scheme->name)->toBe('Level 1 – Peserta (revisi)')
        ->and($scheme->reportMeta()['sheet'])->toBe('PESERTA 2027')
        ->and($scheme->catalog())->toHaveCount($catalogSize)
        ->and($scheme->clusters)->toHaveCount(6);
});

test('a new cluster group gets its name and hidden codes from the system', function (): void {
    Gate::before(fn (): bool => true);
    $levelOneId = QuestionnaireLevel::query()->where('code', 'level_1')->value('id');

    Livewire::actingAs(clusterTemplateManager())
        ->test(CreateSurveyClusterScheme::class)
        ->assertFormFieldDoesNotExist('code')
        ->set('data.questionnaire_level_id', $levelOneId)
        ->set('data.audience', 'asesor')
        ->assertFormSet(['name' => 'Level 1 – Asesor'])
        ->set('data.clusters', [
            'satu' => ['name' => 'Materi Ujian', 'description' => null],
            'dua' => ['name' => 'Materi: Ujian', 'description' => 'Kesesuaian soal'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $scheme = SurveyClusterScheme::query()->where('name', 'Level 1 – Asesor')->sole();

    expect($scheme->code)->toBe('level_1_asesor')
        ->and($scheme->is_active)->toBeTrue()
        ->and($scheme->scale_max)->toBe(5)
        ->and($scheme->questionnaire_level_id)->toBe($levelOneId)
        ->and($scheme->answerWeights())->toBe(SurveyClusterScheme::DEFAULT_ANSWER_WEIGHTS)
        ->and($scheme->clusters->pluck('code', 'name')->all())->toBe(['Materi Ujian' => 'materi_ujian', 'Materi: Ujian' => 'materi_ujian_2']);
});

test('a name typed by the manager is not replaced by the suggestion', function (): void {
    Gate::before(fn (): bool => true);

    Livewire::actingAs(clusterTemplateManager())
        ->test(CreateSurveyClusterScheme::class)
        ->set('data.name', 'Uji Coba Khusus')
        ->set('data.questionnaire_level_id', 'semua')
        ->set('data.audience', 'peserta')
        ->assertFormSet(['name' => 'Uji Coba Khusus']);
});

test('two clusters in one group cannot share a name', function (): void {
    Gate::before(fn (): bool => true);

    Livewire::actingAs(clusterTemplateManager())
        ->test(CreateSurveyClusterScheme::class)
        ->set('data.questionnaire_level_id', 'semua')
        ->set('data.audience', 'peserta')
        ->set('data.clusters', ['satu' => ['name' => 'Materi'], 'dua' => ['name' => 'Materi']])
        ->call('create')
        ->assertHasFormErrors(['clusters.dua.name']);
});

test('renaming a group and its clusters keeps the codes used by reports and imports', function (): void {
    Gate::before(fn (): bool => true);
    $scheme = SurveyClusterScheme::query()->where('code', 'level_1_pelaksana')->sole();
    $cluster = schemeCluster('level_1_pelaksana', 'tata_kelola');

    Livewire::actingAs(clusterTemplateManager())
        ->test(EditSurveyClusterScheme::class, ['record' => $scheme->getRouteKey()])
        ->set('data.name', 'PUK Baru')
        ->set("data.clusters.record-{$cluster->id}.name", 'Tata Kelola Baru')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($scheme->refresh())->name->toBe('PUK Baru')->code->toBe('level_1_pelaksana')
        ->and($cluster->refresh())->name->toBe('Tata Kelola Baru')->code->toBe('tata_kelola');
});

test('the list groups clusters by level and tabs separate used, unused, and inactive ones', function (): void {
    Gate::before(fn (): bool => true);
    $used = SurveyClusterScheme::query()->where('code', 'level_1_peserta')->sole();
    SurveyForm::query()->create(['code' => 'template-peserta', 'name' => 'Template Peserta', 'audience' => 'peserta', 'survey_cluster_scheme_id' => $used->id]);
    $unused = SurveyClusterScheme::factory()->create(['questionnaire_level_id' => null]);
    $inactive = SurveyClusterScheme::factory()->create(['is_active' => false]);

    Livewire::actingAs(clusterTemplateManager())
        ->test(ListSurveyClusterSchemes::class)
        ->assertSeeInOrder(['Level 1', $used->name, 'Semua kuesioner', $unused->name])
        ->set('activeTab', 'used')
        ->assertCanSeeTableRecords([$used])
        ->assertCanNotSeeTableRecords([$unused, $inactive])
        ->set('activeTab', 'unused')
        ->assertCanSeeTableRecords([$unused])
        ->assertCanNotSeeTableRecords([$used, $inactive])
        ->set('activeTab', 'inactive')
        ->assertCanSeeTableRecords([$inactive])
        ->assertCanNotSeeTableRecords([$used, $unused]);
});

test('clusters can be found by the name of a topic inside them', function (): void {
    Gate::before(fn (): bool => true);
    $cluster = schemeCluster('level_1_pelaksana', 'tata_kelola');
    $other = SurveyClusterScheme::factory()->create();

    Livewire::actingAs(clusterTemplateManager())
        ->test(ListSurveyClusterSchemes::class)
        ->searchTable($cluster->name)
        ->assertCanSeeTableRecords([$cluster->scheme])
        ->assertCanNotSeeTableRecords([$other]);
});

test('the form tells what the chosen respondent and level mean for templates', function (): void {
    Gate::before(fn (): bool => true);
    $scheme = SurveyClusterScheme::query()->where('code', 'level_1_peserta')->sole();
    $form = SurveyForm::query()->create(['code' => 'template-peserta', 'name' => 'Template Peserta', 'audience' => 'peserta', 'survey_cluster_scheme_id' => $scheme->id]);

    Livewire::actingAs(clusterTemplateManager())
        ->test(EditSurveyClusterScheme::class, ['record' => $scheme->getRouteKey()])
        ->assertSee(['Dipakai 1 template', $form->name])
        ->set('data.audience', 'asesor')
        ->assertSee('Pengisinya berbeda dengan template yang memakai');

    Livewire::test(CreateSurveyClusterScheme::class)
        ->set('data.questionnaire_level_id', $scheme->questionnaire_level_id)
        ->set('data.audience', 'peserta')
        ->assertSee(['Sudah ada kluster untuk pilihan ini', $scheme->name]);
});

test('the detail page counts only questions from the latest template version', function (): void {
    Gate::before(fn (): bool => true);
    ['form' => $form, 'question' => $oldQuestion] = publishedPukTemplate('Pertanyaan versi lama');
    $cluster = schemeCluster('level_1_pelaksana', 'tata_kelola');
    $oldQuestion->update(['survey_cluster_id' => $cluster->id]);

    $latest = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 2, 'status' => 'draft']);
    $section = SurveySection::create(['survey_form_version_id' => $latest->id, 'code' => 'SEC-2', 'title' => 'Pendapat', 'sort_order' => 1]);
    foreach ([['Ruang ujian bersih', 'linear_scale', $cluster->id], ['Jenis kelamin', 'radio', null], ['Saran perbaikan', 'textarea', null]] as $index => [$label, $type, $clusterId]) {
        SurveyQuestion::create(['survey_section_id' => $section->id, 'survey_cluster_id' => $clusterId, 'code' => 'V2-'.$index, 'type' => $type, 'label' => $label, 'is_required' => false, 'is_active' => true, 'sort_order' => $index]);
    }

    $progress = SurveyClusterScheme::query()->withQuestionProgress()->findOrFail($form->survey_cluster_scheme_id);
    expect((int) $progress->clustered_questions_count)->toBe(1)
        ->and((int) $progress->unclustered_questions_count)->toBe(1);

    Livewire::actingAs(clusterTemplateManager())
        ->test(ViewSurveyClusterScheme::class, ['record' => $form->survey_cluster_scheme_id])
        ->assertOk()
        ->assertSee('Ruang ujian bersih')
        ->assertSee('Jenis kelamin')
        ->assertDontSee('Saran perbaikan')
        ->assertDontSee('Pertanyaan versi lama')
        ->assertDontSee('level_1_pelaksana');
});

test('users without permission cannot open the cluster detail page', function (): void {
    $scheme = SurveyClusterScheme::query()->where('code', 'level_1_peserta')->sole();

    Livewire::actingAs(clusterTemplateManager())
        ->test(ViewSurveyClusterScheme::class, ['record' => $scheme->getRouteKey()])
        ->assertForbidden();
});

test('deleting a cluster asks for confirmation only when questions use it', function (): void {
    Gate::before(fn (): bool => true);
    ['form' => $form, 'question' => $question] = publishedPukTemplate('Ruang ujian bersih');
    $used = schemeCluster('level_1_pelaksana', 'tata_kelola');
    $unused = schemeCluster('level_1_pelaksana', 'sistem');
    $question->update(['survey_cluster_id' => $used->id]);

    $deleteCluster = fn (SurveyCluster $cluster): TestAction => TestAction::make('delete')
        ->schemaComponent('clusters')
        ->arguments(['item' => "record-{$cluster->id}"]);

    Livewire::actingAs(clusterTemplateManager())
        ->test(EditSurveyClusterScheme::class, ['record' => $form->survey_cluster_scheme_id])
        ->mountAction($deleteCluster($unused))
        ->assertActionNotMounted()
        ->mountAction($deleteCluster($used))
        ->assertMountedActionModalSee('1 pertanyaan memakai kluster ini')
        ->callMountedAction()
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SurveyCluster::query()->whereKey([$used->id, $unused->id])->exists())->toBeFalse()
        ->and($question->refresh()->survey_cluster_id)->toBeNull();
});
