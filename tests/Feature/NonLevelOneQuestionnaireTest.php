<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAnswer;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Models\SurveyImportBatch;
use App\Models\SurveyQuestion;
use App\Services\NonLevelOneTemplateWriter;
use App\Services\SurveyFormImportService;
use App\Services\SurveyReportAnalytics;
use App\Services\SurveyResultImportService;
use App\Support\NonLevelOneClusterCatalog;
use Database\Seeders\NonLevelOneTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

/**
 * Judul kolom ekspor Google Form kuesioner Non Level 1 sesuai template impor.
 *
 * @return list<string>
 */
function nonLevelOneExportHeaders(string $audience): array
{
    Storage::disk('local')->makeDirectory('nl1');
    (new NonLevelOneTemplateWriter)->write($audience, Storage::disk('local')->path("nl1/{$audience}-template.xlsx"));

    return SurveyFormImportService::readData("nl1/{$audience}-template.xlsx")['headers'];
}

/**
 * @param  list<string>  $headers
 * @param  list<array<string, string>>  $answers  judul kolom => jawaban
 */
function writeNonLevelOneExport(string $path, array $headers, array $answers): void
{
    $writer = new Writer;
    $writer->openToFile(Storage::disk('local')->path($path));
    $writer->addRow(Row::fromValues($headers));
    foreach ($answers as $answer) {
        $writer->addRow(Row::fromValues(array_map(fn (string $header): string => $answer[$header] ?? '', $headers)));
    }
    $writer->close();
}

test('the Non Level 1 level and the cluster schemes of its five respondent types are installed', function (): void {
    $levelId = QuestionnaireLevel::query()->where('code', NonLevelOneClusterCatalog::LEVEL_CODE)->value('id');
    $schemes = SurveyClusterScheme::query()->where('code', 'like', 'non_level_1_%')->with('clusters')->get()->keyBy('audience');

    expect($levelId)->not->toBeNull()
        ->and($schemes->keys()->sort()->values()->all())->toBe(['asesor', 'pelaksana', 'pengawas', 'peserta', 'tim_layanan'])
        ->and($schemes->every(fn (SurveyClusterScheme $scheme): bool => $scheme->questionnaire_level_id === $levelId && $scheme->scale_max === 4))->toBeTrue()
        ->and($schemes['peserta']->clusters->pluck('code')->all())->toBe(['pendaftaran', 'pelaksanaan', 'asesor', 'pengawas', 'sarpras', 'materi'])
        ->and($schemes['asesor']->clusters->pluck('code')->all())->toBe(['pelaksanaan', 'sarpras', 'materi', 'self_declare']);
});

test('the template seeder creates the five published Non Level 1 templates through the import template format', function (): void {
    $this->seed(NonLevelOneTemplateSeeder::class);

    $forms = SurveyForm::query()->where('code', 'like', 'TPL-NL1-%')->with('clusterScheme')->get()->keyBy('audience');
    $timLayananVersion = $forms['tim_layanan']->versions()->where('status', 'published')->sole();
    $timLayananAssessorRatings = SurveyQuestion::query()
        ->whereHas('section', fn ($query) => $query->where('survey_form_version_id', $timLayananVersion->id))
        ->whereHas('cluster', fn ($query) => $query->where('code', 'asesor'))
        ->where('type', 'linear_scale')
        ->get();

    expect($forms)->toHaveCount(5)
        ->and($forms->every(fn (SurveyForm $form): bool => $form->clusterScheme?->code === 'non_level_1_'.$form->audience))->toBeTrue()
        ->and($timLayananAssessorRatings)->toHaveCount(16)
        ->and($timLayananAssessorRatings->every(fn (SurveyQuestion $question): bool => $question->config['scale_max'] === 4 && $question->config['cluster_item'] === '3'))->toBeTrue();

    $this->seed(NonLevelOneTemplateSeeder::class);
    expect(SurveyForm::query()->where('code', 'like', 'TPL-NL1-%')->count())->toBe(5);
});

test('a PUK Non Level 1 export is detected, imported, and reported per aspect with suggestion frequencies', function (): void {
    $this->seed(NonLevelOneTemplateSeeder::class);
    $level = QuestionnaireLevel::query()->where('code', NonLevelOneClusterCatalog::LEVEL_CODE)->sole();
    $session = AssessmentSession::create([
        'questionnaire_level_id' => $level->id, 'name' => 'Uji Kompetensi JFPPBJ Periode 8',
        'delivery_mode' => 'online', 'status' => 'open', 'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);

    $headers = nonLevelOneExportHeaders('pelaksana');
    $commaOption = 'Penampilan asesor antara lain berpakaian rapi, bersikap sopan, dan menjaga etika selama asesmen';
    $punctualityOption = 'Ketepatan waktu kehadiran asesor dalam pelaksanaan asesmen';
    $base = [
        'Timestamp' => '2026-08-11 10:00:00', 'Email Address' => 'puk@example.com', 'Skema Uji Kompetensi' => 'Kenaikan Jenjang Madya JFPPBJ',
        'Periode/Batch Pelaksanaan Ujian' => 'Periode 8', 'Lokasi Pelaksanaan Ujian' => 'Online',
        'Tanggal Mulai Pelaksanaan Ujian' => '2026-08-11', 'Tanggal Selesai Pelaksanaan Ujian' => '2026-08-12',
        'Pendaftaran Ujian' => '4', 'Pelaksanaan Ujian' => '4', 'Sarana dan Prasarana Ujian' => '4', 'Materi Uji Kompetensi' => '4', 'Asesor Kompetensi' => '4',
    ];
    writeNonLevelOneExport('nl1/puk-jawaban.xlsx', $headers, [
        [...$base, 'Nama PUK' => 'BPSDM Jateng', 'Pengawas Ujian' => '2', 'Saran untuk perbaikan Asesor Kompetensi:' => "{$commaOption}, {$punctualityOption}"],
        [...$base, 'Nama PUK' => 'BPSDM Jateng', 'Email Address' => 'puk2@example.com', 'Pengawas Ujian' => '4', 'Saran untuk perbaikan Asesor Kompetensi:' => $punctualityOption],
    ]);

    $source = SurveyFormImportService::readData('nl1/puk-jawaban.xlsx');
    $form = SurveyForm::query()->where('code', NonLevelOneTemplateSeeder::formCode('pelaksana'))->sole();
    $version = $form->versions()->where('status', 'published')->sole();
    $mapping = SurveyResultImportService::buildMapping($source['headers'], $version, 'pelaksana');
    $targets = collect($mapping)->pluck('target', 'source');

    expect(SurveyResultImportService::detectAudienceFromHeaders($source['headers']))->toBe('pelaksana')
        ->and($targets['Pengawas Ujian'])->toStartWith('question:')
        ->and($targets['Nama PUK'])->toBe('metadata:pelaksana')
        ->and($targets['Skema Uji Kompetensi'])->toBe('metadata:execution_type');

    $batch = SurveyImportBatch::create([
        'original_filename' => 'puk-jawaban.xlsx', 'disk' => 'local', 'path' => 'nl1/puk-jawaban.xlsx', 'status' => 'queued',
        'options' => ['files' => ['peserta' => 'nl1/puk-jawaban.xlsx'], 'session_mode' => 'existing', 'delivery_mode' => 'online', 'audience' => 'pelaksana'],
    ]);
    SurveyResultImportService::processBatch($batch, $form, $mapping, $session->id, 'pelaksana');

    expect($batch->fresh()->status)->toBe('completed')
        ->and($batch->fresh()->success_rows)->toBe(2);

    $report = (new SurveyReportAnalytics('pelaksana', [
        'mode' => 'all', 'levels' => [(string) $level->id], 'programs' => [], 'from' => null, 'to' => null,
    ]))->build();
    $aspects = collect($report['sections'])->pluck('index', 'title');

    expect($report['section_cluster_scheme'])->toBe('non_level_1_pelaksana')
        ->and($aspects['Pengawas Ujian'])->toBe(75.0)
        ->and($aspects['Pendaftaran Ujian'])->toBe(100.0);

    $suggestionAnswers = SurveyAnswer::query()
        ->whereHas('question', fn ($query) => $query->where('label', 'Saran untuk perbaikan Asesor Kompetensi:'))
        ->with('options')
        ->get();
    $optionCounts = $suggestionAnswers->flatMap(fn (SurveyAnswer $answer) => $answer->options->pluck('label'))->countBy();

    expect($optionCounts[$commaOption])->toBe(1)
        ->and($optionCounts[$punctualityOption])->toBe(2);
});

test('checkbox answers keep choices that contain commas', function (): void {
    $options = ['Integritas asesor', 'Penampilan asesor antara lain berpakaian rapi, bersikap sopan, dan menjaga etika selama asesmen'];

    expect(SurveyResultImportService::splitChoiceValue('Penampilan asesor antara lain berpakaian rapi, bersikap sopan, dan menjaga etika selama asesmen, Integritas asesor, Lainnya sendiri', $options))
        ->toBe([$options[1], 'Integritas asesor', 'Lainnya sendiri']);
});
