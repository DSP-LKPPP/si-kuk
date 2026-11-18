<?php

use App\Models\AssessmentSession;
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
