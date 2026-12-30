<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyForms\Pages\ListSurveyForms;
use App\Filament\Resources\SurveySubmissions\Pages\ImportGoogleForm;
use App\Filament\Resources\SurveySubmissions\Pages\ImportSurveyResults;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAnswer;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyImportBatch;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\GoogleFormResponseImporter;
use App\Services\SurveyResultImportService;
use App\Support\BackupGoogleForm;
use Database\Factories\UserFactory;
use Database\Seeders\LevelOneTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

const BACKUP_NIP = '198501012010011007';

beforeEach(function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana', 'super_admin'] as $role) {
        Role::findOrCreate($role, 'web');
    }
    $this->seed(LevelOneTemplateSeeder::class);
    Storage::fake('local');
    $this->version = backupVersion('peserta');
    $this->session = backupSession('LPP Contoh');
    $this->participant = backupMember($this->session, ['identity_number' => BACKUP_NIP]);
});

function backupVersion(string $audience): SurveyFormVersion
{
    return SurveyForm::query()->where('code', LevelOneTemplateSeeder::formCode($audience))->sole()
        ->versions()->where('status', 'published')->sole();
}

function backupSession(string $name, string $tuk = 'tuk_sewaktu_tersebar', string $date = '2026-12-19'): AssessmentSession
{
    return AssessmentSession::query()->create([
        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', 'level_1')->sole()->id,
        'name' => $name, 'delivery_mode' => $tuk, 'status' => 'open', 'starts_at' => $date.' 08:00:00', 'ends_at' => $date.' 11:00:00',
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function backupMember(AssessmentSession $session, array $attributes = [], ?User $user = null, string $role = 'peserta'): User
{
    $user ??= UserFactory::new()->create(['account_status' => 'approved', ...$attributes]);
    $session->sessionMembers()->create(['user_id' => $user->id, 'full_name' => $user->name, 'email' => $user->email, 'identity_number' => $user->identity_number, 'role' => $role]);

    return $user;
}

/**
 * Baris jawaban seperti di spreadsheet Google: kunci adalah judul kolom.
 *
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function backupRow(SurveyFormVersion $version, string $identity, array $overrides = []): array
{
    $definition = BackupGoogleForm::definition($version);
    $row = ['Stempel waktu' => '19/12/2026 13:05:09', BackupGoogleForm::identityTitle($version) => $identity, BackupGoogleForm::EXAM_DATE => '19/12/2026', BackupGoogleForm::ORGANIZER => ''];
    foreach ($definition['sections'] as $section) {
        foreach ($section['questions'] as $question) {
            $row[$question['title']] = $section['branch'] !== null ? '' : match ($question['type']) {
                'scale' => '4',
                'radio', 'select', 'checkbox' => $question['options'][0],
                default => '',
            };
        }
    }

    return [...$row, BackupGoogleForm::HAS_ISSUE => 'Tidak', BackupGoogleForm::ISSUE_DETAIL => '', BackupGoogleForm::ISSUE_HANDLER => '', ...$overrides];
}

/**
 * @param  list<array<string, string>>  $rows
 */
function backupFile(array $rows): string
{
    $stream = fopen('php://temp', 'r+');
    foreach ([array_keys($rows[0]), ...$rows] as $line) {
        fputcsv($stream, $line);
    }
    rewind($stream);
    Storage::disk('local')->put('google-form-imports/jawaban.csv', stream_get_contents($stream));

    return 'google-form-imports/jawaban.csv';
}

function backupTitle(SurveyFormVersion $version, string $label): string
{
    $questions = BackupGoogleForm::questions($version);
    $number = $questions->search(fn ($question): bool => str_starts_with(BackupGoogleForm::plain($question->label), $label));

    return BackupGoogleForm::questionTitle($number, $questions[$number]);
}

/**
 * @return list<array<string, mixed>>
 */
function backupCheck(array ...$rows): array
{
    return app(GoogleFormResponseImporter::class)->check(backupFile($rows))['rows'];
}

function backupImport(array ...$rows): SurveyImportBatch
{
    $importer = app(GoogleFormResponseImporter::class);

    return $importer->importNext($importer->start(backupFile($rows), 'jawaban.csv', range(2, count($rows) + 1), null));
}

function backupAdmin(): User
{
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->forceFill(['terms_accepted_at' => now()])->save();
    $admin->assignRole('super_admin');

    return $admin;
}

it('only asks for what the app cannot know by itself', function (): void {
    $definition = BackupGoogleForm::definition($this->version);

    expect(array_column($definition['identity'], 'title'))->toBe([
        'NIK, NIP, atau email akun PPSDM [KUK-'.$this->version->id.']', 'Tanggal ujian', 'Nama pelaksana uji kompetensi',
    ])->and(array_column($definition['identity'], 'required'))->toBe([true, true, false]);
});

it('opens the failed-participant section only from its answer', function (): void {
    $sections = BackupGoogleForm::definition($this->version)['sections'];
    $branches = array_filter(array_column($sections, 'branch'));

    expect($branches)->toHaveCount(1)
        ->and(reset($branches))->toMatchArray(['answer' => 'Tidak'])
        ->and(reset($branches)['key'])->toBeIn(array_column(array_merge(...array_column($sections, 'questions')), 'key'));
});

it('gives every question of every template a unique column title', function (string $audience): void {
    $titles = array_column(array_merge(...array_column(BackupGoogleForm::definition(backupVersion($audience))['sections'], 'questions')), 'title');

    expect($titles)->not->toBeEmpty()->and(array_unique($titles))->toHaveCount(count($titles));
})->with(['peserta', 'pengawas', 'pelaksana']);

it('imports a response as if it was filled in the app', function (): void {
    $batch = backupImport(backupRow($this->version, BACKUP_NIP));

    $submission = SurveySubmission::query()->sole();
    expect($batch->status)->toBe('completed')
        ->and($submission->user_id)->toBe($this->participant->id)
        ->and($submission->assessment_session_id)->toBe($this->session->id)
        ->and($submission->respondent_name)->toBe($this->participant->name)
        ->and($submission->submitted_at->format('Y-m-d H:i:s'))->toBe('2026-12-19 13:05:09')
        ->and($submission->metadata['source'])->toBe('google_form')
        ->and($submission->institution)->not->toBe('-')
        ->and(SurveyAnswer::query()->where('survey_submission_id', $submission->id)->count())->toBeGreaterThan(10);
});

it('recognises the respondent by', function (string $identity): void {
    $this->participant->update(['email' => 'peserta@example.com']);
    $this->session->sessionMembers()->update(['email' => 'peserta@example.com']);

    expect(backupCheck(backupRow($this->version, $identity))[0])->toMatchArray(['status' => 'ready', 'name' => $this->participant->name]);
})->with([
    'number' => BACKUP_NIP,
    'number with spaces' => '19850101 201001 1 007',
    'email' => 'Peserta@Example.com',
    'number rounded by the spreadsheet' => '198501012010011000',
    'number in scientific notation' => '1.98501012010011E+17',
]);

it('explains which rows cannot be imported', function (array $overrides, string $message): void {
    expect(backupCheck(backupRow($this->version, BACKUP_NIP, $overrides))[0])
        ->status->toBe('problem')
        ->message->toContain($message);
})->with([
    'wrong date' => [['Tanggal ujian' => '20/12/2026'], 'terdaftar pada 19'],
    'no date' => [['Tanggal ujian' => ''], 'Tanggal ujian kosong'],
]);

it('says when the person is not registered or the number is unreadable', function (string $identity, string $message): void {
    expect(backupCheck(backupRow($this->version, $identity))[0]['message'])->toContain($message);
})->with([['3171234567890001', 'Tidak terdaftar'], ['1,98502E+17', 'dibulatkan'], ['', 'kosong']]);

it('asks for the organizer only when there were two exams that day', function (): void {
    $other = backupSession('Universitas Lain');
    backupMember($other, user: $this->participant);

    expect(backupCheck(backupRow($this->version, BACKUP_NIP))[0])->status->toBe('problem')->message->toContain('Universitas Lain');
    expect(backupCheck(backupRow($this->version, BACKUP_NIP, [BackupGoogleForm::ORGANIZER => 'universitas lain']))[0])->toMatchArray(['status' => 'ready', 'session' => 'Universitas Lain']);
});

it('pairs answers in order when sessions share a name and date, and stays safe to upload again', function (): void {
    $twin = backupSession('LPP Contoh');
    backupMember($twin, user: $this->participant);
    $rows = [backupRow($this->version, BACKUP_NIP), backupRow($this->version, BACKUP_NIP, ['Stempel waktu' => '19/12/2026 14:00:00'])];

    expect(array_column(backupCheck(...$rows), 'status'))->toBe(['ready', 'ready']);
    backupImport($rows[0]);
    expect(array_column(backupCheck(...$rows), 'status'))->toBe(['already_submitted', 'ready']);
    backupImport($rows[1]);

    expect(SurveySubmission::query()->orderBy('id')->pluck('assessment_session_id')->all())->toBe([$this->session->id, $twin->id])
        ->and(array_column(backupCheck(...$rows), 'status'))->toBe(['already_submitted', 'already_submitted']);
});

it('skips people who already answered, in the app or twice in the file', function (): void {
    $second = backupMember($this->session, ['identity_number' => '197001011990011001']);
    backupImport(backupRow($this->version, BACKUP_NIP));

    $rows = backupCheck(backupRow($this->version, BACKUP_NIP), backupRow($this->version, $second->identity_number), backupRow($this->version, $second->identity_number));

    expect(array_column($rows, 'status'))->toBe(['already_submitted', 'ready', 'already_submitted'])
        ->and(backupImport(backupRow($this->version, BACKUP_NIP))->status)->toBe('failed')
        ->and(SurveySubmission::query()->count())->toBe(1);
});

it('keeps notes, free answers and conditional answers', function (): void {
    $passed = backupTitle($this->version, collect(BackupGoogleForm::questions($this->version))->first(fn ($question): bool => $question->code === 'L1-LULUS')->label);
    $factor = backupTitle($this->version, 'Menurut saya, faktor yang paling penting');
    $demo = backupTitle($this->version, 'Presentasi dan Demo Aplikasi');
    $note = BackupGoogleForm::noteTitle((int) $demo);

    $batch = backupImport(backupRow($this->version, BACKUP_NIP, [$passed => 'Tidak', $factor => 'Motivasi, Fokus, Doa orang tua', $demo => 'Tidak', $note => 'Tidak sempat']));

    $answer = fn (string $title): SurveyAnswer => SurveyAnswer::query()->with('options')
        ->where('survey_question_id', BackupGoogleForm::questions($this->version)[(int) $title]->id)->sole();
    expect($batch->rows()->value('error_message'))->toBeNull()
        ->and(json_encode($answer($factor)->toArray()))->toContain('Doa orang tua')
        ->and($answer($factor)->options)->toHaveCount(2)
        ->and(json_encode($answer($demo)->toArray()))->toContain('Tidak sempat');
});

it('records an issue with its handler', function (): void {
    backupImport(backupRow($this->version, BACKUP_NIP, [BackupGoogleForm::HAS_ISSUE => 'Ya', BackupGoogleForm::ISSUE_DETAIL => 'Listrik padam', BackupGoogleForm::ISSUE_HANDLER => 'Rina Tim IT']));

    $issue = SurveySubmission::query()->sole()->issue;
    expect(json_encode($issue->toArray()))->toContain('Listrik padam')->toContain('Rina Tim IT');
});

it('refuses files that do not belong to an unchanged backup form', function (Closure $change, string $message): void {
    $row = $change(backupRow($this->version, BACKUP_NIP), $this->version);

    expect(fn () => backupCheck($row))->toThrow(RuntimeException::class, $message);
})->with([
    'other file' => [fn (array $row, SurveyFormVersion $version): array => array_diff_key($row, [BackupGoogleForm::identityTitle($version) => '']), 'bukan dari Google Form cadangan'],
    'question removed' => [fn (array $row, SurveyFormVersion $version): array => array_diff_key($row, [backupTitle($version, 'Presentasi dan Demo Aplikasi') => '']), 'tidak boleh diubah'],
]);

it('can be undone and is left alone by the old import', function (): void {
    $batch = backupImport(backupRow($this->version, BACKUP_NIP));
    $batch->update(['status' => 'processing']);
    SurveyImportBatch::query()->whereKey($batch->id)->update(['updated_at' => now()->subMinute()]);
    SurveyResultImportService::advanceBatchIfStalled($batch->fresh());
    expect($batch->fresh()->status)->toBe('processing');

    SurveyResultImportService::rollbackBatch($batch);
    expect(SurveySubmission::query()->count())->toBe(0);
});

it('accepts the support team, which is not listed per session', function (): void {
    $form = $this->version->form;
    $form->update(['audience' => 'tim_layanan', 'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', 'non_level_1')->sole()->id]);
    $this->session->update(['questionnaire_level_id' => $form->questionnaire_level_id]);
    $member = UserFactory::new()->create(['account_status' => 'approved', 'identity_number' => '197001011990011001']);
    $member->assignRole(Role::findOrCreate('tim_layanan', 'web'));

    $rows = backupCheck(backupRow($this->version->fresh(), $member->email), backupRow($this->version->fresh(), BACKUP_NIP));

    expect(array_column($rows, 'status'))->toBe(['ready', 'problem']);
});

it('reads the Excel download, where dates and times are numbers', function (): void {
    $row = backupRow($this->version, BACKUP_NIP, ['Stempel waktu' => '46375.5452', BackupGoogleForm::EXAM_DATE => '46375']);
    $cells = fn (array $values): string => '<row>'.implode('', array_map(fn (string $value): string => is_numeric($value) && $value !== BACKUP_NIP
        ? "<c><v>{$value}</v></c>"
        : '<c t="inlineStr"><is><t>'.htmlspecialchars($value, ENT_XML1).'</t></is></c>', $values)).'</row>';
    $xml = '';
    foreach ([array_keys($row), array_values($row)] as $line => $values) {
        $column = 'A';
        $xml .= preg_replace_callback('/<c(?= |>)/', function () use (&$column, $line): string {
            return '<c r="'.$column++.($line + 1).'"';
        }, $cells($values));
    }
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path('jawaban.xlsx'), ZipArchive::CREATE);
    $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xml.'</sheetData></worksheet>');
    $zip->close();

    $importer = app(GoogleFormResponseImporter::class);
    expect($importer->check('jawaban.xlsx')['rows'][0])->toMatchArray(['status' => 'ready', 'message' => null]);
    expect($importer->importNext($importer->start('jawaban.xlsx', 'jawaban.xlsx', [2], null))->status)->toBe('completed')
        ->and(SurveySubmission::query()->sole()->submitted_at->format('Y-m-d H:i'))->toBe('2026-12-19 13:05');
});

it('imports in small steps', function (): void {
    $second = backupMember($this->session, ['identity_number' => '197001011990011001']);
    $importer = app(GoogleFormResponseImporter::class);
    $batch = $importer->start(backupFile([backupRow($this->version, BACKUP_NIP), backupRow($this->version, $second->identity_number)]), 'a.csv', [2, 3], null);

    expect($importer->importNext($batch, 1))->status->toBe('processing')->processed_rows->toBe(1);
    expect($importer->importNext($batch, 1))->status->toBe('completed')->success_rows->toBe(2);
});

it('checks and imports from one page', function (): void {
    $this->actingAs(backupAdmin());
    $path = backupFile([backupRow($this->version, BACKUP_NIP), backupRow($this->version, '3171234567890001')]);

    Livewire::test(ImportGoogleForm::class)
        ->set('data.file', [$path])
        ->call('check')
        ->assertHasNoErrors()
        ->assertSee('siap diimport')->assertSee('Tidak terdaftar')->assertSee('Import 1 jawaban')
        ->call('startImport')
        ->assertSee('1 jawaban sudah masuk');

    expect(SurveySubmission::query()->count())->toBe(1);
    Livewire::test(ImportSurveyResults::class)->assertSet('batchId', null);
});

it('offers the script on published templates', function (): void {
    $this->actingAs(backupAdmin());

    Livewire::test(ListSurveyForms::class)
        ->mountTableAction('googleForm', $this->version->survey_form_id)
        ->assertMountedActionModalSee(['Salin skrip', 'KUK-'.$this->version->id]);
});
