<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyForms\Pages\ImportSurveyForm;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyAnswer;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\User;
use App\Services\SurveyFormImportService;
use App\Support\OtherChoiceAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * @param  array<int, array<int, string>>  $responseRows
 * @param  array<int, array<int, string>>|null  $structureRows
 */
function writeImportWorkbook(string $path, array $responseRows, ?array $structureRows = null): void
{
    Storage::disk('local')->makeDirectory(dirname($path));

    $writer = new Writer;
    $writer->openToFile(Storage::disk('local')->path($path));
    $writer->getCurrentSheet()->setName('Form Responses 1');
    foreach ($responseRows as $row) {
        $writer->addRow(Row::fromValues($row));
    }

    if ($structureRows !== null) {
        $writer->addNewSheetAndMakeItCurrent()->setName(SurveyFormImportService::STRUCTURE_SHEET);
        $writer->addRow(Row::fromValues(['Kolom', 'Bagian', 'Keterangan Bagian', 'Jenis', 'Wajib', 'Pilihan', 'Opsi Lainnya', 'Placeholder', 'Skala Min', 'Skala Maks', 'Label Min', 'Label Maks', 'Deskripsi']));
        foreach ($structureRows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
    }

    $writer->close();
}

beforeEach(function (): void {
    Storage::fake('local');
});

test('the structure sheet sets question types, choices, other option, scale, grid and placeholders', function (): void {
    $gridQuestion = 'Saya sudah optimal dalam:';
    writeImportWorkbook('survey-imports/peserta.xlsx', [[
        'Timestamp', 'Nama Lengkap (Tanpa Gelar)', 'Tanggal Pelaksanaan Ujian',
        'Peserta mengalami kendala saat membuat akun',
        'Pengawas Ujian memeriksa Asli Identitas Diri Peserta Sertifikasi',
        'Bahasa yang digunakan pada soal ujian dapat dimengerti',
        "{$gridQuestion} [Persiapan Ujian]", "{$gridQuestion} [Mempelajari Regulasi]",
        'Catatan tambahan',
    ]], [
        ['Timestamp', '-', '', 'Otomatis Google Form', 'Ya', '', 'Tidak', '', '', '', '', '', ''],
        ['Nama Lengkap (Tanpa Gelar)', 'DATA RESPONDEN', '', 'Data identitas', 'Ya', '', 'Tidak', 'Tulis nama lengkap tanpa gelar', '', '', '', '', ''],
        ['Tanggal Pelaksanaan Ujian', 'DATA PELAKSANAAN UJIAN', '', 'Data identitas', 'Ya', '', 'Tidak', '', '', '', '', '', ''],
        ['Peserta mengalami kendala saat membuat akun', 'PENDAFTARAN', 'Penilaian pendaftaran ujian', 'Drop-down', 'Ya', 'Iya | Tidak', 'Tidak', '', '', '', '', '', ''],
        ['Pengawas Ujian memeriksa Asli Identitas Diri Peserta Sertifikasi', 'PENGAWAS', '', 'Kotak centang', 'Ya', 'Iya | Tidak', 'Ya', 'Sebutkan jawaban lain', '', '', '', '', ''],
        ['Bahasa yang digunakan pada soal ujian dapat dimengerti', 'MATERI', '', 'Skala linier', 'Ya', '', 'Tidak', '', '1', '4', 'Sangat Tidak Setuju', 'Sangat Setuju', ''],
        ["{$gridQuestion} [Persiapan Ujian]", 'MATERI', '', 'Kisi pilihan ganda', 'Ya', 'Tidak Setuju | Setuju', 'Tidak', '', '', '', '', '', ''],
        ["{$gridQuestion} [Mempelajari Regulasi]", 'MATERI', '', 'Kisi pilihan ganda', 'Ya', 'Tidak Setuju | Setuju', 'Tidak', '', '', '', '', '', ''],
        ['Catatan tambahan', 'MATERI', '', 'Jawaban singkat', 'Tidak', '', 'Tidak', 'Tulis catatan singkat', '', '', '', '', 'Opsional'],
    ]);

    $preview = SurveyFormImportService::inspect('survey-imports/peserta.xlsx');
    $questions = collect($preview['questions'])->keyBy('label');

    expect($preview['uses_structure_sheet'])->toBeTrue()
        ->and($questions)->toHaveCount(8)
        ->and($questions['Timestamp']['include'])->toBeFalse()
        ->and($questions['Nama Lengkap (Tanpa Gelar)']['include'])->toBeFalse()
        ->and($questions['Tanggal Pelaksanaan Ujian']['include'])->toBeFalse()
        ->and($questions['Peserta mengalami kendala saat membuat akun'])->toMatchArray([
            'type' => 'select', 'options' => ['Iya', 'Tidak'], 'is_required' => true, 'section' => 'PENDAFTARAN', 'include' => true,
        ])
        ->and($questions['Pengawas Ujian memeriksa Asli Identitas Diri Peserta Sertifikasi']['type'])->toBe('checkbox')
        ->and($questions['Pengawas Ujian memeriksa Asli Identitas Diri Peserta Sertifikasi']['config'])->toMatchArray([
            'allow_other' => true, 'other_placeholder' => 'Sebutkan jawaban lain',
        ])
        ->and($questions['Bahasa yang digunakan pada soal ujian dapat dimengerti']['type'])->toBe('linear_scale')
        ->and($questions['Bahasa yang digunakan pada soal ujian dapat dimengerti']['config'])->toMatchArray([
            'scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju',
        ])
        ->and($questions[$gridQuestion]['type'])->toBe('multiple_grid')
        ->and($questions[$gridQuestion]['config']['grid_rows'])->toBe([['label' => 'Persiapan Ujian'], ['label' => 'Mempelajari Regulasi']])
        ->and($questions[$gridQuestion]['config']['grid_columns'])->toBe([['label' => 'Tidak Setuju'], ['label' => 'Setuju']])
        ->and($questions['Catatan tambahan']['type'])->toBe('text')
        ->and($questions['Catatan tambahan']['config']['placeholder'])->toBe('Tulis catatan singkat')
        ->and($questions['Catatan tambahan']['help_text'])->toBe('Opsional');

    $form = SurveyFormImportService::createFormFromImport([
        'name' => 'Kuesioner Peserta Level-1',
        'audience' => 'peserta',
        'questions' => collect($preview['questions'])->where('include', true)->values()->all(),
    ]);

    $version = $form->versions()->with('sections.questions.options')->latest('id')->first();
    $sections = $version->sections->sortBy('sort_order')->values();

    expect($sections->pluck('title')->all())->toBe(['PENDAFTARAN', 'PENGAWAS', 'MATERI'])
        ->and($sections[0]->description)->toBe('Penilaian pendaftaran ujian');

    $checkboxQuestion = $sections[1]->questions->first();
    expect($checkboxQuestion->type)->toBe('checkbox')
        ->and($checkboxQuestion->options->pluck('label')->all())->toBe(['Iya', 'Tidak'])
        ->and(OtherChoiceAnswer::isEnabled($checkboxQuestion->type, $checkboxQuestion->config))->toBeTrue();

    $materiQuestions = $sections[2]->questions->sortBy('sort_order')->values();
    expect($materiQuestions->pluck('type')->all())->toBe(['linear_scale', 'multiple_grid', 'text'])
        ->and($materiQuestions[2]->config['placeholder'])->toBe('Tulis catatan singkat');
});

test('without a structure sheet google form grid columns are merged and short answers get placeholders', function (): void {
    $gridQuestion = 'Menurut saya, waktu ideal maksimal:';
    writeImportWorkbook('survey-imports/hasil.xlsx', [
        ['Timestamp', 'Usia (diisi dengan angka saja)', "{$gridQuestion} [90 Menit]", "{$gridQuestion} [150 Menit]", 'Masukan/Saran', 'Pengajar/Fasilitator Pelatihan'],
        ['14/12/2026 09:00:00', '', 'Setuju', 'Tidak Setuju', '', ''],
        ['14/12/2026 09:05:00', '', 'Sangat Setuju', 'Setuju', '', ''],
    ]);

    $questions = collect(SurveyFormImportService::inspect('survey-imports/hasil.xlsx')['questions'])->keyBy('label');

    expect($questions['Usia (diisi dengan angka saja)']['type'])->toBe('number')
        ->and($questions['Usia (diisi dengan angka saja)']['config']['placeholder'])->toBe('Contoh: 35')
        ->and($questions[$gridQuestion]['type'])->toBe('multiple_grid')
        ->and(array_column($questions[$gridQuestion]['config']['grid_rows'], 'label'))->toBe(['90 Menit', '150 Menit'])
        ->and(array_column($questions[$gridQuestion]['config']['grid_columns'], 'label'))->toContain('Setuju', 'Tidak Setuju', 'Sangat Setuju')
        ->and($questions['Masukan/Saran']['type'])->toBe('textarea')
        ->and($questions['Masukan/Saran']['config']['placeholder'])->toBe('Tuliskan masukan atau saran Anda untuk perbaikan layanan…')
        ->and($questions['Masukan/Saran']['include'])->toBeTrue()
        ->and($questions['Pengajar/Fasilitator Pelatihan']['include'])->toBeFalse();
});

test('respondents can choose the other option and write their own short answer', function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }

    $type = QuestionnaireType::firstOrCreate(['code' => 'uji_kompetensi'], ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true]);
    $level = QuestionnaireLevel::firstOrCreate(['code' => 'level_1'], ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true]);
    $session = AssessmentSession::create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => 'Ujian Daerah Opsi Lainnya',
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Aula BKD',
        'status' => 'open',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(4),
        'registered_participants' => 10,
    ]);

    $form = SurveyForm::create(['assessment_session_id' => $session->id, 'code' => 'FRM-LAINNYA', 'name' => 'Peserta', 'audience' => 'peserta', 'is_active' => true]);
    $version = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now()]);
    $section = SurveySection::create(['survey_form_version_id' => $version->id, 'code' => 'SEC-1', 'title' => 'Pengawas', 'sort_order' => 1]);
    $question = SurveyQuestion::create([
        'survey_section_id' => $section->id,
        'code' => 'Q-1',
        'type' => 'radio',
        'label' => 'Pengawas Ujian memeriksa Asli Identitas Diri Peserta Sertifikasi',
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
        'config' => ['allow_other' => true, 'other_placeholder' => 'Sebutkan jawaban lain'],
    ]);
    foreach (['Iya', 'Tidak'] as $index => $label) {
        SurveyOption::create(['survey_question_id' => $question->id, 'value' => 'option_'.($index + 1), 'label' => $label, 'sort_order' => $index + 1, 'is_active' => true]);
    }
    $shortQuestion = SurveyQuestion::create([
        'survey_section_id' => $section->id,
        'code' => 'Q-2',
        'type' => 'text',
        'label' => 'Catatan tambahan',
        'is_required' => false,
        'is_active' => true,
        'sort_order' => 2,
        'config' => ['placeholder' => 'Tulis catatan singkat'],
    ]);

    $participant = User::create([
        'name' => 'Peserta Lainnya',
        'email' => 'peserta.lainnya@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $participant->forceFill(['terms_accepted_at' => now()])->save();
    $participant->assignRole('peserta');
    $session->sessionMembers()->create(['user_id' => $participant->id, 'full_name' => $participant->name, 'email' => $participant->email, 'role' => 'peserta']);

    $this->actingAs($participant)
        ->get(route('portal.program.open', $session))
        ->assertOk()
        ->assertSee('name="answers_other['.$question->id.']"', false)
        ->assertSee('value="'.OtherChoiceAnswer::VALUE.'"', false)
        ->assertSee('placeholder="Sebutkan jawaban lain"', false)
        ->assertSee('placeholder="Tulis catatan singkat"', false);

    $payload = [
        'respondent_name' => 'Peserta Lainnya',
        'institution' => 'BKD Provinsi',
        'has_issue' => '0',
        'answers' => [$question->id => OtherChoiceAnswer::VALUE],
    ];

    $this->actingAs($participant)
        ->post(route('portal.program.submit', $session), $payload + ['answers_other' => [$question->id => '  ']])
        ->assertSessionHasErrors("answers_other.{$question->id}");

    $this->actingAs($participant)
        ->post(route('portal.program.submit', $session), $payload + ['answers_other' => [$question->id => 'Hanya diperiksa sebagian peserta']])
        ->assertSessionHasNoErrors();

    $answer = SurveyAnswer::query()->where('survey_question_id', $question->id)->sole();

    expect($answer->value_text)->toBe('Hanya diperiksa sebagian peserta')
        ->and($answer->options)->toBeEmpty()
        ->and(SurveyAnswer::query()->where('survey_question_id', $shortQuestion->id)->exists())->toBeFalse();
});

test('template managers can import a template form from an excel file through the import page', function (): void {
    Role::findOrCreate('super_admin', 'web');
    $manager = User::create([
        'name' => 'Pengelola Template',
        'email' => 'pengelola.template@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $manager->forceFill(['terms_accepted_at' => now()])->save();
    $manager->assignRole('super_admin');
    $manager->givePermissionTo(
        Permission::findOrCreate('ViewAny:SurveyForm', 'web'),
        Permission::findOrCreate('Create:SurveyForm', 'web'),
    );

    writeImportWorkbook('fixtures/template.xlsx', [[
        'Timestamp', 'Pengawas Ujian', 'Terdapat indikasi kecurangan pada saat pelaksanaan Uji Kompetensi Level-1 PBJ.', 'Catatan pengawas',
    ]], [
        ['Timestamp', '-', '', 'Otomatis Google Form', 'Ya', '', 'Tidak', '', '', '', '', '', ''],
        ['Pengawas Ujian', 'Identitas', '', 'Data identitas', 'Ya', '', 'Tidak', '', '', '', '', '', ''],
        ['Terdapat indikasi kecurangan pada saat pelaksanaan Uji Kompetensi Level-1 PBJ.', 'Pendapat terhadap Pelaksanaan', '', 'Drop-down', 'Ya', 'Iya | Tidak', 'Tidak', '', '', '', '', '', ''],
        ['Catatan pengawas', 'Pendapat terhadap Pelaksanaan', '', 'Jawaban singkat', 'Tidak', '', 'Tidak', 'Tulis catatan pengawas', '', '', '', '', ''],
    ]);
    $upload = UploadedFile::fake()->createWithContent(
        'Import Kuesioner Pengawas Level-1.xlsx',
        Storage::disk('local')->get('fixtures/template.xlsx'),
    );

    $this->actingAs($manager)
        ->get(SurveyFormResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Import Template dari Excel');

    Livewire::actingAs($manager)
        ->test(ImportSurveyForm::class)
        ->fillForm(['file' => $upload])
        ->call('previewImport')
        ->assertSet('hasPreview', true)
        ->assertSet('data.name', 'Kuesioner Pengawas Level-1')
        ->assertSet('data.audience', 'pengawas')
        ->call('importForm')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $form = SurveyForm::query()->where('name', 'Kuesioner Pengawas Level-1')->sole();
    $questions = $form->versions()->latest('id')->firstOrFail()->sections()->with('questions.options')->get()->flatMap->questions;

    expect($form->audience)->toBe('pengawas')
        ->and($form->assessment_session_id)->toBeNull()
        ->and($questions->pluck('label')->all())->toBe([
            'Terdapat indikasi kecurangan pada saat pelaksanaan Uji Kompetensi Level-1 PBJ.',
            'Catatan pengawas',
        ])
        ->and($questions->first()->type)->toBe('select')
        ->and($questions->first()->options->pluck('label')->all())->toBe(['Iya', 'Tidak'])
        ->and($questions->last()->config['placeholder'])->toBe('Tulis catatan pengawas');
});

test('users without permission to create templates cannot open the import page', function (): void {
    $viewer = User::create([
        'name' => 'Pembaca Template',
        'email' => 'pembaca.template@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $viewer->forceFill(['terms_accepted_at' => now()])->save();
    $viewer->givePermissionTo(Permission::findOrCreate('ViewAny:SurveyForm', 'web'));

    $this->actingAs($viewer)
        ->get(SurveyFormResource::getUrl('import'))
        ->assertForbidden();
});
