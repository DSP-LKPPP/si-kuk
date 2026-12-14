<?php

use App\Models\AssessmentSession;
use App\Models\SurveyImportBatch;
use App\Services\AccountLinkingService;
use App\Services\SurveyFormImportService;
use App\Services\SurveyResultImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('inspects answer frequencies and identifies mixed yes no values', function () {
    Storage::fake('local');
    Storage::disk('local')->put(
        'survey-results.csv',
        "Apakah jawaban benar?\nIya\nTidak\nIya\n1\n",
    );

    $inspection = SurveyResultImportService::inspect('survey-results.csv');

    expect($inspection['questions'][0]['type'])->toBe('radio')
        ->and($inspection['questions'][0]['options'])->toBe(['Iya', 'Tidak'])
        ->and($inspection['value_profiles'][0]['values'])->toBe([
            ['value' => 'Iya', 'count' => 2],
            ['value' => 'Tidak', 'count' => 1],
            ['value' => '1', 'count' => 1],
        ]);
});

test('limits displayed values while reporting omitted distinct values', function () {
    Storage::fake('local');
    $answers = array_merge(['Iya', 'Tidak'], array_map(
        static fn (int $index): string => 'jawaban-'.$index,
        range(1, 50),
    ));
    $rows = implode("\n", $answers);
    Storage::disk('local')->put('survey-results.csv', "Apakah jawaban benar?\n{$rows}\n");

    $inspection = SurveyResultImportService::inspect('survey-results.csv');
    $profile = $inspection['value_profiles'][0];

    expect($profile['values'])->toHaveCount(50)
        ->and($profile['distinct_count'])->toBe(52)
        ->and($profile['omitted_distinct_count'])->toBe(2)
        ->and($profile['omitted_answer_count'])->toBe(2);
});

test('recognizes peserta ujian online metadata columns and groups evaluation questions into structured sections', function () {
    Storage::fake('local');
    $csv = <<<'CSV'
Timestamp,Email Address,Data pelaksanaan Ujian,Tanggal Pelaksanaan Ujian,Lokasi Ujian,Nama Lengkap,Email,Usia ,Pekerjaan,Pendidikan Terakhir,Asal Instansi,Nama Pengawas Utama di BreakoutRoom,Nama Pengawas Penanganan Kendala (bila ada kendala),Catatan kendala yang dialami (bila ada kendala),Pembuatan akun dan pendaftaran ujian pada ppsdm.lkpp.go.id dilakukan secara mandiri oleh Peserta,Peserta mengalami kendala saat membuat akun di ppsdm.lkpp.go.id,Peserta mengalami kendala saat mendaftar ujian,Peserta mengingat informasi akun (username dan password serta email) untuk masuk/login ke ppsdm.lkpp.go.id,Tidak ada perbaikan data diri pada daftar hadir,Aplikasi pembuatan akun mudah digunakan (user friendly),Aplikasi pendaftaran ujian mudah digunakan (user friendly),Persyaratan pendaftaran ujian di ppsdm.lkpp.go.id mudah dipenuhi,Pegawai yang bertugas sigap membantu apabila Peserta mengalami kendala pada saat pendaftaran Ujian,Pengisian Surat Pernyataan kesiapan Tempat Uji Kompetensi tersebar-sewaktu mudah dilakukan,Persyaratan kesiapan Tempat Uji Kompetensi tersebar-sewaktu mudah dipenuhi,"Persyaratan kesiapan Tempat Uji Kompetensi tersebar-sewaktu telah sesuai dengan penggunaannya, yaitu untuk pelaksanaan ujian secara online",Pegawai yang bertugas sigap membantu apabila Peserta bertanya tentang Tempat Uji Kompetensi tersebar-sewaktu,"Selama pelaksanaan ujian, Peserta tidak terkendala dengan jaringan yang digunakan",Selama pelaksanaan ujian tidak terjadi pemadaman listrik,Presentasi  yang disampaikan Pengawas Ujian mudah dipahami,Demo Aplikasi yang disampaikan Pengawas Ujian mudah dipahami,Pengawas Ujian memeriksa Identitas Diri Asli Peserta Sertifikasi,Pengawas Ujian mengatur posisi kamera satu dan/atau kamera dua Peserta Sertifikasi,Pengawas Ujian cepat tanggap memberikan solusi ketika terjadi error/hambatan,Pengawas Ujian meminta untuk unmute salah satu mikrofon perangkat peserta sertifikasi pada aplikasi zoom,Pengawas Ujian menegur peserta yang tidak mematuhi tata tertib,Apakah Anda lulus dalam uji kompetensi sertifikasi PBJP Level-1?,Cara melakukan tanda tangan pada daftar hadir mudah dilakukan
2025-01-30 11:33:20,maulana.aditiya22@gmail.com,Ujian Khusus satu Instansi,2025-01-30,Kantor (Daring),Maulana Aditiya Wilman,maulana.aditiya22@gmail.com,26 - 35 Tahun,ASN,D4/S1/Sederajat,Bawaslu,Laksamana,,,Iya,Tidak,Tidak,Iya,Tidak,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya,Iya
CSV;

    Storage::disk('local')->put('peserta-online.csv', $csv);

    $inspection = SurveyResultImportService::inspect('peserta-online.csv');

    expect($inspection['analysis']['audience_hint'])->toBe('peserta')
        ->and($inspection['analysis']['delivery_mode_hint'])->toBe('online')
        ->and($inspection['analysis']['execution_types'])->toBe(['Ujian Khusus satu Instansi'])
        ->and($inspection['analysis']['institutions_count'])->toBe(1)
        ->and($inspection['analysis']['date_range']['min'])->toBe('2025-01-30')
        ->and(SurveyResultImportService::isNonQuestionHeader('Data pelaksanaan Ujian'))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Tanggal Pelaksanaan Ujian'))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Lokasi Ujian'))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Usia '))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Pekerjaan'))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Pendidikan Terakhir'))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Asal Instansi'))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Nama Pengawas Utama di BreakoutRoom'))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Nama Pengawas Penanganan Kendala (bila ada kendala)'))->toBeTrue()
        ->and(SurveyResultImportService::isNonQuestionHeader('Catatan kendala yang dialami (bila ada kendala)'))->toBeTrue();

    $evaluationQuestions = array_values(array_filter(
        $inspection['questions'],
        fn (array $q): bool => ! SurveyResultImportService::isNonQuestionHeader((string) $q['label']),
    ));

    expect($evaluationQuestions)->toHaveCount(24);

    $sections = SurveyFormImportService::groupQuestionsIntoSections($evaluationQuestions, 'peserta');
    $sectionTitles = array_column($sections, 'title');

    expect($sectionTitles)->toBe([
        'Pendaftaran & Akun PPSDM',
        'Kesiapan Tempat Uji Kompetensi (TUK) Tersebar-Sewaktu',
        'Sarana, Jaringan & Administrasi Ujian',
        'Kinerja Pengawas Ujian (Breakout Room)',
        'Hasil Uji Kompetensi',
    ]);
});

test('recognizes onsite peserta, pengawas, and penyelenggara CSVs and merges into normalized pelaksana sessions', function () {
    Storage::fake('local');

    $pesertaOnsiteCsv = <<<'CSV'
Timestamp,Email Address,NIK/NIP,Tanggal Pelaksanaan ,Lokasi Pelaksanaan ,Nama Lengkap (Tanpa Gelar),Usia (diisi dengan angka saja),Pekerjaan,Pendidikan Terakhir,Asal Instansi,Nama Pengawas Ujian,Pelaksana Uji Kompetensi,Pembuatan akun dan pendaftaran ujian dilakukan secara mandiri oleh Peserta,Apakah Anda lulus dalam uji kompetensi sertifikasi PBJP Level-1?
2025-01-23 13:50:47,peserta1@example.com,198806202010121004,2025-01-23,TUK BDA Sukamandi,Adi Surya,36,ASN,D4/S1/Sederajat,kkp,laksamana ,Balai Diklat Aparatur KKP ,Iya,Iya
CSV;

    $pengawasOnsiteCsv = <<<'CSV'
Timestamp,Tanggal Pelaksanaan ,Pengawas Ujian,Pelaksana Uji Kompetensi,Lokasi Pelaksanaan ,Peserta Sertifikasi membawa Identitas Diri Asli,Layout ruang ujian dan jarak antar Peserta Sertifikasi sesuai dengan ketentuan,Terdapat kendala teknis pada Peserta Sertifikasi,Pelaksana Uji Kompetensi menjanjikan kelulusan bagi Peserta Sertifikasi,Tuliskan kendala yang terjadi pada saat pelaksanaan uji kompetensi secara keseluruhaan (Bila ada)
2025-01-23 14:13:59,2025-01-23,Laksamana,balai diklat aparatur kkp,TUK BDA Sukamandi,Iya,Ya,Tidak,Tidak,Tidak ada kendala
CSV;

    $pelaksanaOnsiteCsv = <<<'CSV'
Timestamp,Pelaksana Uji Kompetensi,Tanggal Pelaksanaan ,Pengawas Ujian,Pengajar/Fasilitator Pelatihan,Lokasi Pelaksanaan,Kemudahan prosedur pengajuan uji kompetensi,Tuliskan kendala yang terjadi pada saat pelaksanaan uji kompetensi (bila ada)
2025-01-23 14:05:27,BALAI DIKLAT APARATUR KKP,2025-01-23,Laksamana,Dr. Budi,TUK BDA Sukamandi,Setuju,Jaringan sempat terputus 10 menit saat pembukaan
CSV;

    Storage::disk('local')->put('peserta-daerah.csv', $pesertaOnsiteCsv);
    Storage::disk('local')->put('pengawas-daerah.csv', $pengawasOnsiteCsv);
    Storage::disk('local')->put('pelaksana-daerah.csv', $pelaksanaOnsiteCsv);

    $pesertaInspection = SurveyResultImportService::inspect('peserta-daerah.csv');
    $pengawasInspection = SurveyResultImportService::inspect('pengawas-daerah.csv');
    $pelaksanaInspection = SurveyResultImportService::inspect('pelaksana-daerah.csv');

    expect($pesertaInspection['analysis']['audience_hint'])->toBe('peserta')
        ->and($pesertaInspection['analysis']['delivery_mode_hint'])->toBe('ujian_daerah')
        ->and($pengawasInspection['analysis']['audience_hint'])->toBe('pengawas')
        ->and($pengawasInspection['analysis']['delivery_mode_hint'])->toBe('ujian_daerah')
        ->and($pelaksanaInspection['analysis']['audience_hint'])->toBe('pelaksana')
        ->and($pelaksanaInspection['analysis']['delivery_mode_hint'])->toBe('ujian_daerah');

    // Create 3 forms and import all 3 CSVs with split_by_execution
    foreach ([
        ['file' => 'peserta-daerah.csv', 'audience' => 'peserta', 'inspection' => $pesertaInspection],
        ['file' => 'pengawas-daerah.csv', 'audience' => 'pengawas', 'inspection' => $pengawasInspection],
        ['file' => 'pelaksana-daerah.csv', 'audience' => 'pelaksana', 'inspection' => $pelaksanaInspection],
    ] as $item) {
        $questions = array_values(array_filter(
            $item['inspection']['questions'],
            fn (array $q): bool => ! SurveyResultImportService::isNonQuestionHeader((string) $q['label']),
        ));
        $form = SurveyResultImportService::createFormFromResultImport([
            'name' => 'Form '.ucfirst($item['audience']),
            'audience' => $item['audience'],
            'questions' => $questions,
            'filename' => $item['file'],
        ]);
        $version = $form->versions()->orderByDesc('version')->first();
        $mapping = SurveyResultImportService::buildMapping($item['inspection']['headers'], $version, $item['audience']);

        SurveyResultImportService::import([
            'path' => $item['file'],
            'disk' => 'local',
            'form' => $form,
            'mapping' => $mapping,
            'session_mode' => 'split_by_execution',
            'delivery_mode' => 'ujian_daerah',
            'audience' => $item['audience'],
        ], null);
    }

    $sessions = AssessmentSession::query()->get();
    expect($sessions)->toHaveCount(1);

    $session = $sessions->first();
    expect($session->name)->toBe('Balai Diklat Aparatur KKP')
        ->and($session->delivery_mode)->toBe('ujian_daerah')
        ->and($session->starts_at)->toBeNull()
        ->and($session->ends_at)->toBeNull()
        ->and($session->metadata['assessment_date'] ?? null)->toBe('2025-01-23')
        ->and($session->submissions()->where('respondent_type', 'peserta')->count())->toBe(1)
        ->and($session->submissions()->where('respondent_type', 'pengawas')->count())->toBe(1)
        ->and($session->submissions()->where('respondent_type', 'pelaksana')->count())->toBe(1);

    $pesertaSub = $session->submissions()->where('respondent_type', 'peserta')->first();
    $pengawasSub = $session->submissions()->where('respondent_type', 'pengawas')->first();
    $pelaksanaSub = $session->submissions()->where('respondent_type', 'pelaksana')->first();

    expect($pesertaSub->respondent_name)->toBe('Adi Surya')
        ->and($pesertaSub->identity_number)->toBe('198806202010121004')
        ->and($pesertaSub->institution)->toBe('KKP')
        ->and($pesertaSub->main_proctor_name)->toBe('Laksamana')
        ->and($pesertaSub->execution_label)->toBe('Balai Diklat Aparatur KKP')
        ->and($pesertaSub->has_issue)->toBeFalse()
        ->and($pengawasSub->respondent_name)->toBe('Laksamana')
        ->and($pengawasSub->main_proctor_name)->toBe('Laksamana')
        ->and($pengawasSub->has_issue)->toBeFalse() // "Tidak ada kendala" is recognized as non-issue
        ->and($pelaksanaSub->respondent_name)->toBe('Balai Diklat Aparatur KKP')
        ->and($pelaksanaSub->main_proctor_name)->toBe('Laksamana')
        ->and($pelaksanaSub->facilitator_name)->toBe('Dr. Budi')
        ->and($pelaksanaSub->has_issue)->toBeTrue()
        ->and($pelaksanaSub->issue)->not->toBeNull()
        ->and($pelaksanaSub->issue->issue_handler_name)->toBe('Laksamana')
        ->and($pelaksanaSub->issue->issue_description)->toBe('Jaringan sempat terputus 10 menit saat pembukaan');

    // Verify attendance & participation rate cross-check on AssessmentSession
    $session->update([
        'registered_participants' => 10,
        'present_participants' => 8,
    ]);

    expect($session->fresh()->is_attendance_matched)->toBeFalse()
        ->and($session->fresh()->participationRate())->toBe(12.5);

    // Verify AccountLinkingService synchronizes legacy data to accounts
    $syncStats = AccountLinkingService::syncAllLegacyData(
        autoCreateStaffAccounts: true,
        autoCreateParticipantAccounts: true,
    );

    expect($syncStats['created_users'])->toBe(3)
        ->and($pesertaSub->fresh()->user_id)->not->toBeNull()
        ->and($pengawasSub->fresh()->user_id)->not->toBeNull()
        ->and($pelaksanaSub->fresh()->user_id)->not->toBeNull()
        ->and($session->fresh()->pengawas()->where('users.id', $pengawasSub->fresh()->user_id)->exists())->toBeTrue()
        ->and($session->fresh()->pelaksana()->where('users.id', $pelaksanaSub->fresh()->user_id)->exists())->toBeTrue();
});

test('generates standard google form specification and csv template from database schema', function () {
    $specOnline = SurveyResultImportService::googleFormStandardSpecification('peserta', 'online');
    $specDaerah = SurveyResultImportService::googleFormStandardSpecification('peserta', 'ujian_daerah');
    $specPengawas = SurveyResultImportService::googleFormStandardSpecification('pengawas', 'ujian_daerah');
    $specPelaksana = SurveyResultImportService::googleFormStandardSpecification('pelaksana', 'ujian_daerah');

    expect($specOnline['all_headers'])->toContain('Timestamp', 'Data pelaksanaan Ujian', 'Tanggal Pelaksanaan Ujian', 'Nama Pengawas Utama di BreakoutRoom')
        ->and($specDaerah['all_headers'])->toContain('Timestamp', 'Pelaksana Uji Kompetensi', 'Tanggal Pelaksanaan', 'NIK/NIP')
        ->and($specPengawas['all_headers'])->toContain('Timestamp', 'Tanggal Pelaksanaan', 'Pengawas Ujian', 'Pelaksana Uji Kompetensi')
        ->and($specPelaksana['all_headers'])->toContain('Timestamp', 'Pelaksana Uji Kompetensi', 'Tanggal Pelaksanaan', 'Pengajar/Fasilitator Pelatihan');

    $csv = SurveyResultImportService::generateStandardCsvTemplate('peserta', 'online');
    expect($csv)->toContain('Tanggal Pelaksanaan Ujian')
        ->and($csv)->toContain('Ujian Khusus satu Instansi');
});

test('merges 3 separate files per exam event using pelaksana, assessment date, proctor, and location', function () {
    Storage::fake('local');

    $pesertaCsv = <<<'CSV'
Timestamp,Email Address,NIK/NIP,Tanggal Pelaksanaan,Lokasi Pelaksanaan,Nama Lengkap (Tanpa Gelar),Usia,Pekerjaan,Pendidikan Terakhir,Asal Instansi,Nama Pengawas Ujian,Pelaksana Uji Kompetensi,Apakah Anda lulus dalam uji kompetensi sertifikasi PBJP Level-1?
2025-01-23 13:50:47,peserta1@example.com,198806202010121004,2025-01-23,TUK BDA Sukamandi,Adi Surya,36,ASN,D4/S1/Sederajat,KKP,Laksamana,Balai Diklat Aparatur KKP,Iya
2025-02-14 14:10:00,peserta2@example.com,199001012015011001,2025-02-14,TUK BDA Jakarta,Budi Hartono,34,ASN,D4/S1/Sederajat,KKP,Bambang,Balai Diklat Aparatur KKP,Iya
CSV;

    $pengawasCsv = <<<'CSV'
Timestamp,Tanggal Pelaksanaan,Pengawas Ujian,Pelaksana Uji Kompetensi,Lokasi Pelaksanaan,Peserta Sertifikasi membawa Identitas Diri Asli
2025-01-23 15:00:00,2025-01-23,laksamana,Balai Diklat Aparatur KKP,TUK BDA Sukamandi,Iya
2025-02-14 15:00:00,2025-02-14,bambang,Balai Diklat Aparatur KKP,TUK BDA Jakarta,Iya
CSV;

    $pelaksanaCsv = <<<'CSV'
Timestamp,Pelaksana Uji Kompetensi,Tanggal Pelaksanaan,Pengawas Ujian,Pengajar/Fasilitator Pelatihan,Lokasi Pelaksanaan,Kemudahan prosedur pengajuan uji kompetensi
2025-01-23 16:00:00,BALAI DIKLAT APARATUR KKP,2025-01-23,Laksamana,Dr. Budi,TUK BDA Sukamandi,Setuju
2025-02-14 16:00:00,BALAI DIKLAT APARATUR KKP,2025-02-14,Bambang,Dr. Siti,TUK BDA Jakarta,Setuju
CSV;

    Storage::disk('local')->put('multi-peserta.csv', $pesertaCsv);
    Storage::disk('local')->put('multi-pengawas.csv', $pengawasCsv);
    Storage::disk('local')->put('multi-pelaksana.csv', $pelaksanaCsv);

    foreach ([
        ['file' => 'multi-peserta.csv', 'audience' => 'peserta'],
        ['file' => 'multi-pengawas.csv', 'audience' => 'pengawas'],
        ['file' => 'multi-pelaksana.csv', 'audience' => 'pelaksana'],
    ] as $item) {
        $inspection = SurveyResultImportService::inspect($item['file']);
        $questions = array_values(array_filter(
            $inspection['questions'],
            fn (array $q): bool => ! SurveyResultImportService::isNonQuestionHeader((string) $q['label']),
        ));
        $form = SurveyResultImportService::createFormFromResultImport([
            'name' => 'Form Multi '.ucfirst($item['audience']),
            'audience' => $item['audience'],
            'questions' => $questions,
            'filename' => $item['file'],
        ]);
        $version = $form->versions()->orderByDesc('version')->first();
        $mapping = SurveyResultImportService::buildMapping($inspection['headers'], $version, $item['audience']);

        SurveyResultImportService::import([
            'path' => $item['file'],
            'disk' => 'local',
            'form' => $form,
            'mapping' => $mapping,
            'session_mode' => 'split_by_exam_event',
            'delivery_mode' => 'ujian_daerah',
            'audience' => $item['audience'],
        ], null);
    }

    $sessions = AssessmentSession::query()->orderBy('id')->get();
    expect($sessions)->toHaveCount(2);

    $firstSession = $sessions[0];
    $secondSession = $sessions[1];

    expect($firstSession->metadata['assessment_date'] ?? null)->toBe('2025-01-23')
        ->and($firstSession->submissions()->where('respondent_type', 'peserta')->count())->toBe(1)
        ->and($firstSession->submissions()->where('respondent_type', 'pengawas')->count())->toBe(1)
        ->and($firstSession->submissions()->where('respondent_type', 'pelaksana')->count())->toBe(1)
        ->and($firstSession->metadata['exam_relations'][0]['proctor_name'] ?? null)->toBe('Laksamana')
        ->and($firstSession->metadata['exam_relations'][0]['is_fully_linked'] ?? false)->toBeTrue()
        ->and($secondSession->metadata['assessment_date'] ?? null)->toBe('2025-02-14')
        ->and($secondSession->submissions()->where('respondent_type', 'peserta')->count())->toBe(1)
        ->and($secondSession->submissions()->where('respondent_type', 'pengawas')->count())->toBe(1)
        ->and($secondSession->submissions()->where('respondent_type', 'pelaksana')->count())->toBe(1)
        ->and($secondSession->metadata['exam_relations'][0]['proctor_name'] ?? null)->toBe('Bambang')
        ->and($secondSession->metadata['exam_relations'][0]['is_fully_linked'] ?? false)->toBeTrue();
});

test('runs the single file path when only one onsite file is uploaded instead of failing multi file merge', function () {
    Storage::fake('local');

    $pengawasCsv = <<<'CSV'
Timestamp,Tanggal Pelaksanaan,Pengawas Ujian,Pelaksana Uji Kompetensi,Lokasi Pelaksanaan,Peserta Sertifikasi membawa Identitas Diri Asli
2025-04-11 15:00:00,2025-04-11,Laksamana,Balai Diklat Aparatur KKP,TUK BDA Sukamandi,Iya
CSV;

    Storage::disk('local')->put('single-pengawas.csv', $pengawasCsv);

    $inspection = SurveyResultImportService::inspect('single-pengawas.csv');
    $questions = array_values(array_filter(
        $inspection['questions'],
        fn (array $q): bool => ! SurveyResultImportService::isNonQuestionHeader((string) $q['label']),
    ));
    $form = SurveyResultImportService::createFormFromResultImport([
        'name' => 'Form Pengawas Tunggal',
        'audience' => 'pengawas',
        'questions' => $questions,
        'filename' => 'single-pengawas.csv',
    ]);
    $version = $form->versions()->orderByDesc('version')->first();
    $mapping = SurveyResultImportService::buildMapping($inspection['headers'], $version, 'pengawas');

    $batch = SurveyImportBatch::create([
        'original_filename' => 'single-pengawas.csv',
        'disk' => 'local',
        'path' => 'single-pengawas.csv',
        'status' => 'queued',
        'options' => [
            'files' => ['peserta' => 'single-pengawas.csv'],
            'session_mode' => 'split_by_execution',
            'delivery_mode' => 'ujian_daerah',
            'audience' => 'pengawas',
        ],
    ]);

    SurveyResultImportService::processBatch($batch, $form, $mapping, null, 'pengawas');

    expect($batch->fresh()->status)->toBe('completed')
        ->and($batch->fresh()->success_rows)->toBe(1)
        ->and(AssessmentSession::query()->count())->toBe(1);
});

test('rolls back an import batch and cleans up submissions, answers, issues, and auto-created sessions', function () {
    Storage::fake('local');

    $csv = <<<'CSV'
Timestamp,Pelaksana Uji Kompetensi,Tanggal Pelaksanaan,Pengawas Ujian,Pengajar/Fasilitator Pelatihan,Lokasi Pelaksanaan,Kemudahan prosedur pengajuan uji kompetensi,Tuliskan kendala yang terjadi pada saat pelaksanaan uji kompetensi (bila ada)
2025-03-10 14:05:27,LPKN Pusat,2025-03-10,Eva Nurdinna,Dr. Budi,Jakarta,Setuju,AC ruang ujian kurang dingin
CSV;

    Storage::disk('local')->put('rollback-test.csv', $csv);
    $inspection = SurveyResultImportService::inspect('rollback-test.csv');
    $questions = array_values(array_filter(
        $inspection['questions'],
        fn (array $q): bool => ! SurveyResultImportService::isNonQuestionHeader((string) $q['label']),
    ));
    $form = SurveyResultImportService::createFormFromResultImport([
        'name' => 'Form Rollback Test',
        'audience' => 'pelaksana',
        'questions' => $questions,
        'filename' => 'rollback-test.csv',
    ]);
    $version = $form->versions()->orderByDesc('version')->first();
    $mapping = SurveyResultImportService::buildMapping($inspection['headers'], $version, 'pelaksana');

    $batch = SurveyResultImportService::import([
        'path' => 'rollback-test.csv',
        'disk' => 'local',
        'form' => $form,
        'mapping' => $mapping,
        'session_mode' => 'split_by_execution',
        'delivery_mode' => 'ujian_daerah',
        'audience' => 'pelaksana',
    ], null);

    expect($batch->status)->toBe('completed')
        ->and($batch->success_rows)->toBe(1)
        ->and(AssessmentSession::query()->count())->toBe(1);

    $rollbackStats = SurveyResultImportService::rollbackBatch($batch);

    expect($rollbackStats['deleted_submissions'])->toBe(1)
        ->and($rollbackStats['deleted_sessions'])->toBe(1)
        ->and(AssessmentSession::query()->count())->toBe(0)
        ->and($batch->fresh()->status)->toBe('rolled_back')
        ->and($batch->fresh()->success_rows)->toBe(0)
        ->and($batch->rows()->where('status', 'rolled_back')->count())->toBe(1);
});

test('keeps empty self-closing xlsx cells blank at their exact column index without shifting subsequent columns', function () {
    Storage::fake('local');

    $xlsxPath = Storage::disk('local')->path('nullable-columns-test.xlsx');
    $zip = new ZipArchive;
    expect($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();

    $sharedStringsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="7" uniqueCount="7">
    <si><t>Timestamp</t></si>
    <si><t>Nama Lengkap</t></si>
    <si><t>Catatan Opsional</t></si>
    <si><t>Pertanyaan 1</t></si>
    <si><t>2026-01-24 09:00:00</t></si>
    <si><t>Budi Santoso</t></si>
    <si><t>Sangat Baik</t></si>
</sst>
XML;

    // Row 2 has self-closing empty cell <c r="C2" s="1"/> followed by <c r="D2" t="s"><v>6</v></c>
    $sheet1Xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <sheetData>
        <row r="1">
            <c r="A1" t="s"><v>0</v></c>
            <c r="B1" t="s"><v>1</v></c>
            <c r="C1" t="s"><v>2</v></c>
            <c r="D1" t="s"><v>3</v></c>
        </row>
        <row r="2">
            <c r="A2" t="s"><v>4</v></c>
            <c r="B2" t="s"><v>5</v></c>
            <c r="C2" s="1"/>
            <c r="D2" t="s"><v>6</v></c>
        </row>
    </sheetData>
</worksheet>
XML;

    $zip->addFromString('xl/sharedStrings.xml', $sharedStringsXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);
    $zip->close();

    $data = SurveyFormImportService::readData('nullable-columns-test.xlsx', 'local');

    expect($data['headers'])->toBe(['Timestamp', 'Nama Lengkap', 'Catatan Opsional', 'Pertanyaan 1'])
        ->and($data['rows'])->toHaveCount(1)
        ->and($data['rows'][0][0])->toBe('2026-01-24 09:00:00')
        ->and($data['rows'][0][1])->toBe('Budi Santoso')
        ->and($data['rows'][0][2])->toBe('')
        ->and($data['rows'][0][3])->toBe('Sangat Baik');
});

test('organizes imported excel files into structured date and audience folders with readable filenames', function () {
    Storage::fake('local');
    Storage::disk('local')->put('survey-result-imports/01JKY89Z3Q7X9R2M4N6P8Q1234.csv', "Timestamp,Pengawas Ujian\n2026-01-24 09:00:00,Eva Nurdinna\n");

    $organized = SurveyResultImportService::organizeImportFileStorage(
        'survey-result-imports/01JKY89Z3Q7X9R2M4N6P8Q1234.csv',
        'local',
        'pengawas',
        'Kuesioner Pengawas LPKN Jakarta.csv',
    );

    expect($organized['original_filename'])->toBe('Kuesioner Pengawas LPKN Jakarta.csv')
        ->and($organized['archive_directory'])->toStartWith('riwayat-import-excel/'.now()->format('Y-m').'/'.now()->format('Y-m-d').'/pengawas')
        ->and($organized['archived_filename'])->toContain('_pengawas_kuesioner-pengawas-lpkn-jakarta.csv')
        ->and(Storage::disk('local')->exists($organized['path']))->toBeTrue();
});

test('detects metadata variations like Diponegoro vs DIPONEGORO and applies spreadsheet edits during import', function () {
    Storage::fake('local');

    $csv = <<<'CSV'
Timestamp,Pelaksana Uji Kompetensi,Tanggal Pelaksanaan,Pengawas Ujian,Lokasi Pelaksanaan,Kemudahan prosedur pengajuan uji kompetensi
2026-01-24 09:00:00,DIPONEGORO,2026-01-24,EVA NURDINNA,Semarang,Setuju
2026-01-24 09:15:00,Diponegoro,2026-01-24,Eva Nurdinna,Semarang,Sangat Setuju
2026-01-24 09:30:00,Universitas Diponegoro,2026-01-24,eva nurdinna,Semarang,Setuju
CSV;

    Storage::disk('local')->put('diponegoro-test.csv', $csv);

    $metaProfiles = SurveyResultImportService::extractMetadataCleaningProfiles('diponegoro-test.csv', 'local', 'pelaksana');
    expect($metaProfiles)->not->toBeEmpty()
        ->and($metaProfiles[0]['source'])->toBe('Pelaksana Uji Kompetensi')
        ->and($metaProfiles[0]['smart_groups'])->not->toBeEmpty();

    $cleaningRules = [
        'Pelaksana Uji Kompetensi' => [
            'DIPONEGORO' => 'Universitas Diponegoro',
            'Diponegoro' => 'Universitas Diponegoro',
        ],
        '__ci__' => [
            'Pelaksana Uji Kompetensi' => [
                'diponegoro' => 'Universitas Diponegoro',
            ],
            'Pengawas Ujian' => [
                'eva nurdinna' => 'Eva Nurdinna',
            ],
        ],
        '__cell_overrides__' => [
            4 => [
                'Lokasi Pelaksanaan' => 'Kampus Tembalang Semarang',
            ],
        ],
    ];

    $slice = SurveyResultImportService::getInteractiveSpreadsheetSlice(
        'diponegoro-test.csv',
        'local',
        1,
        15,
        'all',
        'all',
        '',
        'pelaksana',
        $cleaningRules,
    );

    expect($slice['edited_cells_count'])->toBeGreaterThanOrEqual(4)
        ->and($slice['rows'][0]['cells'][1]['value'])->toBe('Universitas Diponegoro')
        ->and($slice['rows'][1]['cells'][1]['value'])->toBe('Universitas Diponegoro')
        ->and($slice['rows'][2]['cells'][4]['value'])->toBe('Kampus Tembalang Semarang');
});

test('auto-corrects compact dates like 22Jan, official acronyms like IAPI LKPP TNI AU, academic degrees, and entity clusters', function () {
    Storage::fake('local');

    // 1. Tanggal tanpa spasi / singkatan bulan
    expect(SurveyResultImportService::parseDate('22Jan', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22Jan2026')?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22-Jan-26')?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('17Agst2025')?->format('Y-m-d'))->toBe('2025-08-17')
        ->and(SurveyResultImportService::parseDate('Senin, 22 Jan 2026')?->format('Y-m-d'))->toBe('2026-01-22');

    // 2. Tanggal dengan waktu (pukul/jam/WIB) dan variasi format
    expect(SurveyResultImportService::parseDate('22/01/2026 08:00', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22/1/2026 08:00', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22/01/2026 08:00:00', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22 Januari 2026 pukul 08.00', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22 Januari 2026 jam 08.00', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22/01/2026 (Senin)', 2026)?->format('Y-m-d'))->toBe('2026-01-22');

    // 3. Format spasi dan underscore
    expect(SurveyResultImportService::parseDate('22_01_2026', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22 01 26', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('22 01 2026', 2026)?->format('Y-m-d'))->toBe('2026-01-22')
        ->and(SurveyResultImportService::parseDate('2026 01 22', 2026)?->format('Y-m-d'))->toBe('2026-01-22');

    // 4. Singkatan resmi instansi / organisasi (IAPI, LKPP, TNI AU, TNI AD, TNI AL)
    expect(SurveyResultImportService::normalizeOrganizerName('Iapi'))->toBe('IAPI')
        ->and(SurveyResultImportService::normalizeOrganizerName('Lkpp'))->toBe('LKPP')
        ->and(SurveyResultImportService::normalizeOrganizerName('TNI Au'))->toBe('TNI AU')
        ->and(SurveyResultImportService::normalizeOrganizerName('Tni Ad'))->toBe('TNI AD')
        ->and(SurveyResultImportService::normalizeOrganizerName('TNI Al'))->toBe('TNI AL')
        ->and(SurveyResultImportService::normalizeOrganizerName('balai diklat iapi jakarta'))->toBe('Balai Diklat IAPI Jakarta');

    // 3. Nama orang (Huruf pertama besar) & singkatan gelar akademik/profesi (Dr., S.E., S.Kom., M.M., M.T., Ph.D.)
    expect(SurveyResultImportService::normalizeRespondentName('eva nurdinna, s.e., m.m.'))->toBe('Eva Nurdinna, S.E., M.M.')
        ->and(SurveyResultImportService::normalizeRespondentName('DR. BUDI SANTOSO, S.KOM, M.T'))->toBe('Dr. Budi Santoso, S.Kom., M.T.')
        ->and(SurveyResultImportService::normalizeRespondentName('prof. dr. ir. hendra wijaya, ph.d'))->toBe('Prof. Dr. Ir. Hendra Wijaya, Ph.D.');

    // 4. Generate otomatis metadata replacements & smart_groups candidates
    $csv = <<<'CSV'
Timestamp,Pelaksana Uji Kompetensi,Tanggal Pelaksanaan,Pengawas Ujian,Lokasi Pelaksanaan,Kemudahan prosedur pengajuan uji kompetensi
2026-01-24 09:00:00,Iapi,22Jan,eva nurdinna, s.e.,jakarta,Setuju
2026-01-24 09:15:00,TNI Au,22Jan2026,DR. BUDI SANTOSO, S.KOM,Bandung,Sangat Setuju
2026-01-24 09:30:00,DIPONEGORO,2026-01-22,Eva Nurdinna, S.E.,Semarang,Setuju
2026-01-24 09:45:00,Universitas Diponegoro,22-Jan-26,Eva Nurdinna, S.E.,Semarang,Setuju
CSV;

    Storage::disk('local')->put('auto-correct-test.csv', $csv);

    $autoResult = SurveyResultImportService::generateAutoMetadataReplacements('auto-correct-test.csv', 'local', 'pelaksana', []);

    expect($autoResult)->toBeArray()
        ->and($autoResult['Pelaksana Uji Kompetensi'] ?? null)->toBeArray()
        ->and($autoResult['Pelaksana Uji Kompetensi']['Iapi'] ?? null)->toBe('IAPI')
        ->and($autoResult['Pelaksana Uji Kompetensi']['TNI Au'] ?? null)->toBe('TNI AU')
        ->and($autoResult['Pelaksana Uji Kompetensi']['DIPONEGORO'] ?? null)->toBe('Universitas Diponegoro')
        ->and($autoResult['Tanggal Pelaksanaan']['22Jan'] ?? null)->toBe('2026-01-22')
        ->and($autoResult['Tanggal Pelaksanaan']['22Jan2026'] ?? null)->toBe('2026-01-22')
        ->and($autoResult['Tanggal Pelaksanaan']['22-Jan-26'] ?? null)->toBe('2026-01-22')
        ->and($autoResult['Pengawas Ujian']['eva nurdinna'] ?? null)->toBe('Eva Nurdinna')
        ->and($autoResult['Pengawas Ujian']['DR. BUDI SANTOSO'] ?? null)->toBe('Dr. Budi Santoso');
});
