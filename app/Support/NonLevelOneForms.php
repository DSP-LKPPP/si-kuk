<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SurveyCluster;
use App\Support\RespondentType as Type;

/**
 * Definisi kuesioner Non Level 1 (PPK Tipe A/B, Pokja Pemilihan, Kepala UKPBJ, Perpindahan & Kenaikan
 * Jenjang JFPPBJ) untuk lima jenis responden, sesuai Google Form "Kuesioner Uji Sertifikasi Pengadaan
 * Barang/Jasa Pemerintah (Non Level 1)". Dipakai untuk template impor pertanyaan, seeder template,
 * dan katalog skema kluster.
 *
 * Tiap aspek (Pendaftaran, Pelaksanaan, Asesor, Pengawas, Sarana & Prasarana, Materi) berisi satu
 * penilaian skala 1–4, pilihan saran perbaikan (tidak dinilai, ditampilkan sebagai frekuensi), dan
 * isian alasan. Asesor juga mengisi Self Declare (Ya/Tidak).
 */
final class NonLevelOneForms
{
    /** @var array<string, array{number: int, name: string}> */
    public const ASPECTS = [
        'pendaftaran' => ['number' => 1, 'name' => 'Pendaftaran Ujian'],
        'pelaksanaan' => ['number' => 2, 'name' => 'Pelaksanaan Ujian'],
        'asesor' => ['number' => 3, 'name' => 'Asesor Kompetensi'],
        'pengawas' => ['number' => 4, 'name' => 'Pengawas Ujian'],
        'sarpras' => ['number' => 5, 'name' => 'Sarana dan Prasarana Ujian'],
        'materi' => ['number' => 6, 'name' => 'Materi Uji Kompetensi'],
        'self_declare' => ['number' => 7, 'name' => 'Self Declare Asesor Kompetensi'],
    ];

    /** Tim Layanan dapat menilai hingga 16 asesor pada satu periode uji kompetensi. */
    public const MAX_ASSESSORS = 16;

    /** @var list<string> */
    private const TIM_LAYANAN_ASSESSOR_SUGGESTIONS = [
        'Ketepatan waktu kehadiran asesor dalam pelaksanaan asesmen',
        'Kelengkapan dan keterbacaan catatan hasil asesmen pada lembar MUK',
        'Ketepatan waktu penyampaian berkas hasil asesmen (misalnya lembar MUK dan dokumen pendukung lainnya)',
        'Penampilan asesor antara lain berpakaian rapi, bersikap sopan, dan menjaga etika selama asesmen',
        'Integritas asesor dalam pelaksanaan asesmen',
        'Kerahasiaan hasil asesmen dan pengelolaan dokumen asesmen',
    ];

    private const REASON = 'Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:';

    /**
     * Definisi kuesioner per jenis responden.
     *
     * @return array<string, array{name: string, description: string, sections: list<array{title: string, description: string, questions: list<array<string, mixed>>}>}>
     */
    public static function definitions(): array
    {
        return [
            Type::PESERTA => self::peserta(),
            Type::ASESOR => self::asesor(),
            Type::PENGAWAS => self::pengawas(),
            Type::PELAKSANA => self::pelaksana(),
            Type::TIM_LAYANAN => self::timLayanan(),
        ];
    }

    /**
     * Kode aspek (kluster) yang dinilai pada kuesioner satu jenis responden, berurutan.
     *
     * @return list<string>
     */
    public static function aspectsFor(string $audience): array
    {
        $aspects = [];
        foreach (self::definitions()[$audience]['sections'] ?? [] as $section) {
            foreach ($section['questions'] as $question) {
                if ($question['cluster'] !== null && ! in_array($question['cluster'], $aspects, true)) {
                    $aspects[] = $question['cluster'];
                }
            }
        }

        usort($aspects, fn (string $a, string $b): int => self::ASPECTS[$a]['number'] <=> self::ASPECTS[$b]['number']);

        return $aspects;
    }

    /**
     * @return array{name: string, description: string, sections: list<array<string, mixed>>}
     */
    private static function peserta(): array
    {
        return [
            'name' => 'Kuesioner Peserta Non Level 1',
            'description' => "Halo, Peserta Sertifikasi! 👋\nTerima kasih telah mengikuti Uji Sertifikasi Pengadaan Barang/Jasa Pemerintah. Masukan yang Anda berikan sangat berharga untuk membantu Direktorat Sertifikasi Profesi LKPP meningkatkan kualitas layanan, proses asesmen, serta penyelenggaraan uji kompetensi di masa mendatang.\nMohon meluangkan waktu 3-5 menit untuk mengisi kuesioner ini secara objektif sesuai pengalaman Anda. Seluruh jawaban akan digunakan sebagai bahan evaluasi dan peningkatan mutu layanan.\nTerima kasih atas partisipasi dan kontribusi Anda.",
            'sections' => [
                self::section('Identitas Diri Peserta', '', [
                    self::identity('Nama', 'text'),
                    self::identity('NIP/NRP', 'text'),
                    self::question('Pangkat/Golongan', 'text', true),
                    self::identity('Asal Instansi', 'text'),
                    self::identity('Pekerjaan', 'radio', ['PNS', 'PPPK', 'TNI', 'POLRI'], allowOther: true),
                    self::identity('Pendidikan Terakhir', 'radio', ['SLTA/Sederajat', 'D1/D2/D3', 'D4/Strata 1', 'Strata 2', 'Strata 3']),
                    self::question('Latar Belakang Pelatihan', 'radio', true, ['Melalui Pelatihan', 'Tidak Melalui Pelatihan']),
                    self::question('Latar Belakang Pengalaman', 'radio', true, ['Memiliki Pengalaman di bidang Pengadaan Barang/Jasa', 'Tidak Memiliki Pengalaman di bidang Pengadaan Barang/Jasa']),
                ]),
                self::section('Identitas Pelaksanaan Ujian', '', [
                    self::identity('Skema Uji Kompetensi', 'radio', ['Perpindahan Jabatan JFPPBJ', 'Kenaikan Jenjang Muda JFPPBJ', 'Kenaikan Jenjang Madya JFPPBJ', 'PPK Tipe B', 'PPK Tipe A', 'Pokja Pemilihan Umum', 'Pokja Pemilihan Khusus', 'Kepala UKPBJ']),
                    self::question('Periode/Batch Pelaksanaan Ujian', 'text', true),
                    self::identity('Lokasi Pelaksanaan Ujian', 'radio', ['Online', 'Offline']),
                    self::identity('Tanggal Mulai Pelaksanaan Ujian', 'date'),
                    self::question('Tanggal Selesai Pelaksanaan Ujian', 'date', true),
                    self::identity('Nama Pengawas Ujian (Jika menggunakan salah satu metode uji tes tertulis)', 'text'),
                    self::question('Nama Asesor Kompetensi', 'text', false),
                    self::identity('Nama Pelaksana Uji Kompetensi (Jika melalui PUK)', 'text'),
                    self::question('Tanggal Mulai Pelatihan (jika melalui pelatihan)', 'date', false),
                    self::question('Tanggal Selesai Pelatihan (jika melalui pelatihan)', 'date', false),
                ]),
                self::section('Penilaian Terhadap Pendaftaran Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas layanan pendaftaran ujian. Mohon berikan penilaian yang objektif sesuai dengan pengalaman Anda selama proses pendaftaran, mulai dari penerimaan informasi, pemenuhan persyaratan, hingga penyelesaian pendaftaran ujian.', [
                    self::rating('pendaftaran', 'Pendaftaran Ujian'),
                    self::suggestions('pendaftaran', 'Saran perbaikan pada tahap pendaftaran ujian:', ['Kejelasan jadwal ujian', 'Kejelasan tata cara pendaftaran', 'Kemudahan memperoleh informasi persyaratan uji kompetensi', 'Kemudahan pengisian formulir pendaftaran', 'Kejelasan informasi bukti portofolio yang harus disampaikan pada setiap indikator kompetensi', 'Dukungan Pelaksana Uji Kompetensi (PUK) dalam proses persiapan ujian']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Pelaksanaan Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama mengikuti ujian, termasuk pelaksanaan tata tertib, dukungan petugas, serta penanganan kendala yang mungkin terjadi selama ujian berlangsung.', [
                    self::rating('pelaksanaan', 'Pelaksanaan Ujian'),
                    self::suggestions('pelaksanaan', 'Saran perbaikan pada tahap pelaksanaan ujian:', ['Metode Uji Kompetensi', 'Kejelasan prosedur dan tata tertib pelaksanaan ujian', 'Komunikasi dan kerja sama Panitia/Pelaksana Uji Kompetensi (PUK)', 'Kesesuaian waktu pelaksanaan ujian dengan jadwal yang telah ditetapkan', 'Kinerja pengawas LKPP selama pelaksanaan ujian', 'Dukungan penanganan kendala teknis selama pelaksanaan ujian']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Asesor Kompetensi', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan asesmen oleh Asesor Kompetensi. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama proses asesmen, termasuk aspek komunikasi, profesionalisme, pemberian umpan balik, dan pelaksanaan asesmen secara keseluruhan.', [
                    self::rating('asesor', 'Asesor Kompetensi'),
                    self::suggestions('asesor', 'Saran untuk perbaikan Asesor Kompetensi:', ['Kemampuan asesor dalam menggali bukti kompetensi peserta', 'Pemberian kesempatan peserta untuk mendemonstrasikan kompetensi yang dimiliki', 'Kejelasan penyampaian keputusan asesmen', 'Pemberian umpan balik dan tindak lanjut hasil asesmen', 'Kemampuan komunikasi asesor selama asesmen', 'Penampilan asesor antara lain berpakaian rapi, bersikap sopan, dan menjaga etika selama asesmen', 'Ketepatan waktu kehadiran asesor dalam pelaksanaan asesmen', 'Integritas asesor dalam pelaksanaan asesmen (tidak meminta atau menerima pembayaran/fasilitas tambahan diluar ketentuan)']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                    self::question("[Catatan Untuk Asesor (Diisi apabila terdapat catatan)]\nNama Asesor", 'textarea', false),
                    self::question("[Catatan Untuk Asesor (Diisi apabila terdapat catatan)]\nCatatan terkait Asesor (jika ada)", 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Pengawas Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan tugas Pengawas Ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama mengikuti ujian, termasuk aspek komunikasi, penyampaian informasi, pengawasan pelaksanaan ujian, serta penanganan kendala yang terjadi selama ujian berlangsung.', [
                    self::rating('pengawas', 'Pengawas Ujian'),
                    self::suggestions('pengawas', 'Saran untuk perbaikan Pengawas Ujian:', ['Pemeriksaan identitas peserta sertifikasi', 'Pemeriksaan buku regulasi/modul pelatihan PBJ  (Khusus ujian Offline)', 'Kejelasan penyampaian materi dan demonstrasi aplikasi ujian', 'Kemampuan komunikasi pengawas ujian', 'Pengaturan dan verifikasi posisi kamera peserta sertifikasi', 'Kecepatan dan ketepatan penanganan kendala teknis', 'Pengawasan penerapan tata tertib ujian', 'Integritas Pengawas dalam pelaksanaan ujian (tidak meminta atau menerima pembayaran/fasilitas tambahan diluar ketentuan)']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                    self::question("[Catatan Untuk Pengawas (Diisi apabila terdapat catatan)]\nNama Pengawas", 'textarea', false),
                    self::question("[Catatan Untuk Pengawas (Diisi apabila terdapat catatan)]\nCatatan terkait Pengawas (jika ada)", 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Sarana & Prasarana Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kesiapan dan kualitas sarana serta prasarana pendukung pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda, termasuk penggunaan sistem informasi, aplikasi ujian, dan pemenuhan kebutuhan teknis selama ujian berlangsung.', [
                    self::rating('sarpras', 'Sarana dan Prasarana Ujian'),
                    self::suggestions('sarpras', 'Saran untuk perbaikan sarana dan prasarana Ujian:', ['Kemudahan penggunaan sistem informasi/aplikasi ujian', 'Kemudahan penggunaan sistem informasi untuk unggah dokumen portofolio', 'Kejelasan informasi mengenai sarana dan prasarana ujian (Tempat Uji Kompetensi) yang harus disiapkan', 'Kemudahan pemenuhan sarana dan prasarana ujian  (Tempat Uji Kompetensi) sesuai ketentuan']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Materi Uji Kompetensi', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas Materi Uji Kompetensi. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama mengikuti ujian, termasuk aspek kejelasan, relevansi, dan kesesuaian materi dengan kompetensi yang diujikan.', [
                    self::rating('materi', 'Materi Uji Kompetensi'),
                    self::suggestions('materi', 'Saran untuk perbaikan Materi Uji Kompetensi:', ['Kejelasan bahasa yang digunakan dalam soal ujian', 'Kecukupan waktu untuk menyelesaikan seluruh soal ujian', 'Kesesuaian soal ujian dengan materi pelatihan yang telah diberikan']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                    self::information('materi', 1, 'Membawa modul/regulasi membantu saya dalam menjawab soal-soal ujian tertulis', ['Ya', 'Tidak']),
                    self::information('materi', 2, 'Pengalaman saya di bidang pengadaan membantu saya dalam menjawab soal ujian', ['Ya', 'Tidak']),
                    self::information('materi', 3, 'Pelatihan yang saya ikuti membantu saya menjawab soal ujian (Apabila mengikuti pelatihan)', ['Ya', 'Tidak']),
                ]),
            ],
        ];
    }

    /**
     * @return array{name: string, description: string, sections: list<array<string, mixed>>}
     */
    private static function asesor(): array
    {
        return [
            'name' => 'Kuesioner Asesor Non Level 1',
            'description' => "Halo, Asesor Kompetensi! 👋\nTerima kasih atas kontribusi dan dedikasi Anda dalam pelaksanaan asesmen kompetensi. Kuesioner ini bertujuan untuk memperoleh masukan terkait penyelenggaraan uji kompetensi sebagai bagian dari upaya penjaminan mutu Direktorat Sertifikasi Profesi LKPP.\nMohon berkenan mengisi kuesioner ini berdasarkan pengalaman pelaksanaan asesmen yang telah dilakukan. Masukan yang diberikan akan menjadi bahan evaluasi untuk peningkatan kualitas layanan dan penyelenggaraan sertifikasi kompetensi.\nTerima kasih atas kerja sama dan dukungan Anda.",
            'sections' => [
                self::section('Identitas Diri Asesor', '', [
                    self::identity('Nama', 'text'),
                    self::identity('Asal Instansi', 'text'),
                ]),
                self::section('Identitas Pelaksanaan Ujian', '', [
                    self::identity('Skema Uji Kompetensi', 'radio', ['Perpindahan Jabatan JFPPBJ', 'Kenaikan Jenjang Muda JFPPBJ', 'Kenaikan Jenjang Madya JFPPBJ', 'PPK Tipe B', 'PPK Tipe A', 'Pokja Pemilihan Umum', 'Pokja Pemilihan Khusus', 'Kepala UKPBJ']),
                    self::question('Periode/Batch Pelaksanaan Ujian', 'text', true),
                    self::identity('Lokasi Pelaksanaan Ujian', 'radio', ['Online', 'Offline']),
                    self::identity('Tanggal Mulai Asesmen', 'date'),
                    self::question('Tanggal Selesai Asesmen', 'date', true),
                ]),
                self::section('Penilaian Terhadap Pelaksanaan Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama proses asesmen, termasuk pelaksanaan tata tertib, dukungan petugas, serta penanganan kendala yang mungkin terjadi selama ujian berlangsung.', [
                    self::rating('pelaksanaan', 'Pelaksanaan Ujian'),
                    self::suggestions('pelaksanaan', 'Saran perbaikan pada tahap pelaksanaan ujian:', ['Metode Uji Kompetensi', 'Kejelasan prosedur dan tata tertib pelaksanaan ujian', 'Kesiapan teknisi IT dalam mendukung pelaksanaan uji kompetensi', 'Kesesuaian waktu pelaksanaan ujian dengan jadwal yang telah ditetapkan', 'Pelaksana Uji Kompetensi (PUK) komunikatif dan kooperatif', 'Tim Layanan LKPP komunikatif dan kooperatif']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Self Declare Asesor Kompetensi', 'Bagian ini merupakan self-assessment atas pelaksanaan tugas Asesor Kompetensi. Mohon memberikan penilaian secara objektif terhadap pelaksanaan asesmen yang telah Saudara lakukan, termasuk aspek komunikasi, penggalian bukti kompetensi, pemberian umpan balik, penyampaian hasil asesmen, dan kepatuhan terhadap ketentuan yang berlaku.', [
                    self::declaration(1, 'Saya menghadiri pelaksanaan asesmen sesuai dengan waktu yang telah disepakati', 'ya'),
                    self::declaration(2, 'Saya menggunakan kemampuan komunikasi yang efektif selama proses asesmen.', 'ya'),
                    self::declaration(3, 'Saya berupaya menggali seluruh bukti kompetensi yang relevan sesuai dengan latar belakang pelatihan dan/atau pengalaman asesi.', 'ya'),
                    self::declaration(4, 'Saya memberikan umpan balik yang konstruktif kepada asesi beserta informasi tindak lanjut hasil asesmen.', 'ya'),
                    self::declaration(5, 'Saya mencatatkan hasil jawaban asesi pada lembar Materi Uji Kompetensi (MUK) secara jelas dan efektif.', 'ya'),
                    self::declaration(6, 'Saya menyampaikan hasil asesmen kepada asesi sesuai ketentuan.', 'ya'),
                    self::declaration(7, 'Terdapat perubahan hasil asesmen setelah proses pleno.', 'tidak'),
                    self::declaration(8, 'Saya tidak meminta atau menerima pembayaran, hadiah, maupun fasilitas di luar ketentuan yang berlaku.', 'ya'),
                    self::question("[Catatan Untuk Asesi (Diisi apabila terdapat catatan)] \nNama Asesi", 'textarea', false),
                    self::question("[Catatan Untuk Asesi (Diisi apabila terdapat catatan)]\nCatatan terkait Asesi (jika ada)", 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Sarana & Prasarana Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kesiapan dan kualitas sarana serta prasarana pendukung pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda, termasuk penggunaan sistem informasi, aplikasi ujian, dan pemenuhan kebutuhan teknis selama asesmen berlangsung.', [
                    self::rating('sarpras', 'Sarana dan Prasarana Ujian'),
                    self::suggestions('sarpras', 'Saran untuk perbaikan sarana dan prasarana ujian:', ['Kesesuaian tata letak ruang ujian dengan ketentuan (misalnya jarak antar peserta minimal 1 meter, posisi meja sesuai ketentuan, dan pengaturan ruang mendukung pelaksanaan ujian)', 'Kesesuaian pengaturan kamera peserta sertifikasi (misalnya penggunaan 2 perangkat kamera dan posisi kamera sesuai ketentuan ujian)', 'Kemudahan akses dokumen portofolio melalui sistem informasi', 'Kejelasan informasi mengenai sarana dan prasarana ujian (Tempat Uji Kompetensi) yang harus disiapkan']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian terhadap Materi Uji Kompetensi', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas Materi Uji Kompetensi. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama asesmen, termasuk aspek kejelasan, relevansi, dan kesesuaian materi dengan kompetensi yang diujikan.', [
                    self::rating('materi', 'Materi Uji Kompetensi'),
                    self::suggestions('materi', 'Saran untuk perbaikan Materi Uji Kompetensi:', ['Ketepatan waktu penyampaian Materi Uji Kompetensi kepada asesor (paling lambat H-1 hari kerja sebelum pelaksanaan ujian)', 'Kesesuaian bukti portofolio dengan prinsip VATM (Valid, Asli, Terkini, dan Memadai)', 'Kesesuaian berkas Materi Uji Kompetensi (MUK) dengan skema sertifikasi', 'Kelengkapan perangkat Materi Uji Kompetensi yang digunakan', 'Kejelasan instruksi dan dokumen Materi Uji Kompetensi', 'Kesesuaian metode asesmen dengan kompetensi yang diujikan', 'Kecukupan waktu pelaksanaan asesmen untuk menggali kompetensi peserta', 'Kemudahan penggunaan dan pengelolaan dokumen MUK selama asesmen']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
            ],
        ];
    }

    /**
     * @return array{name: string, description: string, sections: list<array<string, mixed>>}
     */
    private static function pengawas(): array
    {
        return [
            'name' => 'Kuesioner Pengawas Non Level 1',
            'description' => "Halo, Pengawas Ujian! 👋\nTerima kasih atas peran aktif Anda dalam menjaga kelancaran dan integritas pelaksanaan uji kompetensi. Kuesioner ini disusun untuk memperoleh masukan sebagai bagian dari proses penjaminan mutu penyelenggaraan sertifikasi kompetensi.\nMohon mengisi kuesioner ini berdasarkan pengalaman dan pengamatan selama pelaksanaan ujian. Setiap masukan yang diberikan akan digunakan untuk perbaikan dan peningkatan kualitas layanan di masa mendatang.\nTerima kasih atas partisipasi Anda.",
            'sections' => [
                self::section('Identitas Diri Pengawas', '', [
                    self::identity('Nama', 'text'),
                    self::identity('Unit Kerja', 'text'),
                ]),
                self::section('Identitas Pelaksanaan Ujian', '', [
                    self::identity('Skema Uji Kompetensi', 'radio', ['Perpindahan Jabatan JFPPBJ', 'Kenaikan Jenjang Muda JFPPBJ', 'Kenaikan Jenjang Madya JFPPBJ', 'PPK Tipe B', 'PPK Tipe A', 'Pokja Pemilihan Umum', 'Pokja Pemilihan Khusus', 'Kepala UKPBJ']),
                    self::question('Periode/Batch Pelaksanaan Ujian', 'text', true),
                    self::identity('Lokasi Pelaksanaan Ujian', 'radio', ['Online', 'Offline']),
                    self::identity('Tanggal Uji Tes Tertulis', 'date'),
                ]),
                self::section('Penilaian Terhadap Pelaksanaan Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama proses ujian, termasuk pelaksanaan tata tertib, dukungan petugas, serta penanganan kendala yang mungkin terjadi selama ujian berlangsung.', [
                    self::rating('pelaksanaan', 'Pelaksanaan Ujian'),
                    self::suggestions('pelaksanaan', 'Saran perbaikan pada tahap pelaksanaan ujian:', ['Kesesuaian waktu pelaksanaan ujian dengan jadwal yang telah ditetapkan', 'Kejelasan informasi dan koordinasi pelaksanaan ujian dari Tim Layanan LKPP', 'Kecepatan respons Tim Layanan LKPP dalam memberikan bantuan dan klarifikasi', 'Dukungan Tim Layanan LKPP dalam penyelesaian kendala pelaksanaan ujian', 'Kejelasan pembagian peran dan tanggung jawab para pihak dalam pelaksanaan ujian']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Sarana & Prasarana Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kesiapan dan kualitas sarana serta prasarana pendukung pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda, termasuk penggunaan sistem informasi, aplikasi ujian, dan pemenuhan kebutuhan teknis selama asesmen berlangsung.', [
                    self::rating('sarpras', 'Sarana dan Prasarana Ujian'),
                    self::suggestions('sarpras', 'Saran untuk perbaikan sarana dan prasarana ujian:', ['Kesesuaian tata letak ruang ujian dengan ketentuan (misalnya jarak antar peserta minimal 1 meter, posisi meja sesuai ketentuan, dan pengaturan ruang mendukung pelaksanaan ujian)', 'Kesesuaian pengaturan kamera peserta sertifikasi (misalnya penggunaan 2 perangkat kamera dan posisi kamera sesuai ketentuan ujian)', 'Kesiapan sistem informasi/aplikasi pendukung ujian (misalnya Zoom)', 'Keandalan sistem informasi/aplikasi selama pelaksanaan ujian']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian terhadap Materi Uji Kompetensi', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas Materi Uji Kompetensi. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama ujian, termasuk laporan kejelasan, relevansi, dan kesesuaian materi dengan kompetensi yang diujikan.', [
                    self::rating('materi', 'Materi Uji Kompetensi'),
                    self::suggestions('materi', 'Saran untuk perbaikan Materi Uji Kompetensi:', ['Terdapat laporan kesalahan penulisan pada soal ujian', 'Terdapat laporan pengulangan soal', 'Terdapat laporan ketidaksesuaian soal dengan regulasi yang berlaku', 'Kecukupan waktu pengerjaan soal oleh peserta']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
            ],
        ];
    }

    /**
     * @return array{name: string, description: string, sections: list<array<string, mixed>>}
     */
    private static function pelaksana(): array
    {
        return [
            'name' => 'Kuesioner PUK Non Level 1',
            'description' => "Halo, Pelaksana Uji Kompetensi (PUK)! 👋\nTerima kasih atas kerja sama dan komitmen Anda dalam mendukung penyelenggaraan Uji Sertifikasi Pengadaan Barang/Jasa Pemerintah. Kuesioner ini merupakan bagian dari proses penjaminan mutu untuk memperoleh masukan terkait pelaksanaan ujian dan layanan pendukung yang diberikan.\nMohon mengisi kuesioner ini berdasarkan pengalaman selama penyelenggaraan uji kompetensi. Setiap masukan yang diberikan akan menjadi bahan evaluasi dan perbaikan berkelanjutan guna meningkatkan kualitas layanan sertifikasi kompetensi.\nTerima kasih atas partisipasi dan kerja samanya.",
            'sections' => [
                self::section('Identitas Pelaksana Uji Kompetensi', '', [
                    self::identity('Nama PUK', 'text'),
                ]),
                self::section('Identitas Pelaksanaan Ujian', '', [
                    self::identity('Skema Uji Kompetensi', 'radio', ['Perpindahan Jabatan JFPPBJ', 'Kenaikan Jenjang Muda JFPPBJ', 'Kenaikan Jenjang Madya JFPPBJ', 'PPK Tipe B', 'PPK Tipe A', 'Pokja Pemilihan Umum', 'Pokja Pemilihan Khusus', 'Kepala UKPBJ']),
                    self::question('Periode/Batch Pelaksanaan Ujian', 'text', true),
                    self::identity('Lokasi Pelaksanaan Ujian', 'radio', ['Online', 'Offline']),
                    self::identity('Tanggal Mulai Pelaksanaan Ujian', 'date'),
                    self::question('Tanggal Selesai Pelaksanaan Ujian', 'date', true),
                ]),
                self::section('Penilaian Terhadap Pendaftaran Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas layanan pendaftaran ujian. Mohon berikan penilaian yang objektif sesuai dengan pengalaman Anda selama proses pendaftaran, mulai dari penerimaan informasi, pemenuhan persyaratan, hingga penyelesaian pendaftaran ujian.', [
                    self::rating('pendaftaran', 'Pendaftaran Ujian'),
                    self::suggestions('pendaftaran', 'Saran perbaikan pada tahap pendaftaran ujian:', ['Kejelasan jadwal ujian', 'Kejelasan tata cara pendaftaran', 'Kemudahan memperoleh informasi persyaratan uji kompetensi', 'Kemudahan pengisian formulir pendaftaran', 'Kejelasan informasi bukti portofolio yang harus disampaikan pada setiap indikator kompetensi', 'Dukungan Tim Layanan LKPP dalam penyelesaian kendala persiapan ujian']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Pelaksanaan Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama pelaksanaan ujian, termasuk pelaksanaan tata tertib, dukungan petugas, serta penanganan kendala yang mungkin terjadi selama ujian berlangsung.', [
                    self::rating('pelaksanaan', 'Pelaksanaan Ujian'),
                    self::suggestions('pelaksanaan', 'Saran perbaikan pada tahap pelaksanaan ujian:', ['Kesesuaian waktu pelaksanaan ujian dengan jadwal yang telah ditetapkan', 'Kejelasan informasi dan koordinasi pelaksanaan ujian dari Tim Layanan LKPP', 'Kecepatan respons Tim Layanan LKPP dalam memberikan bantuan dan klarifikasi', 'Dukungan Tim Layanan LKPP dalam penyelesaian kendala pelaksanaan ujian', 'Kejelasan pembagian peran dan tanggung jawab para pihak dalam pelaksanaan ujian', 'Ketersediaan identitas peserta']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Asesor Kompetensi', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan asesmen oleh Asesor Kompetensi. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama proses asesmen, termasuk aspek komunikasi, profesionalisme, pemberian umpan balik, dan pelaksanaan asesmen secara keseluruhan.', [
                    self::rating('asesor', 'Asesor Kompetensi'),
                    self::suggestions('asesor', 'Saran untuk perbaikan Asesor Kompetensi:', ['Penampilan asesor antara lain berpakaian rapi, bersikap sopan, dan menjaga etika selama asesmen', 'Ketepatan waktu kehadiran asesor dalam pelaksanaan asesmen', 'Integritas asesor dalam pelaksanaan asesmen (tidak meminta atau menerima pembayaran/fasilitas tambahan diluar ketentuan)']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                    self::question("[Catatan Untuk Asesor (Diisi apabila terdapat catatan)]\nNama Asesor", 'textarea', false),
                    self::question("[Catatan Untuk Asesor (Diisi apabila terdapat catatan)]\nCatatan terkait Asesor (jika ada)", 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Pengawas Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan tugas Pengawas Ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama mengikuti ujian, termasuk aspek komunikasi, penyampaian informasi, pengawasan pelaksanaan ujian, serta penanganan kendala yang terjadi selama ujian berlangsung.', [
                    self::rating('pengawas', 'Pengawas Ujian'),
                    self::suggestions('pengawas', 'Saran untuk perbaikan Pengawas Ujian:', ['Pemeriksaan buku regulasi/modul pelatihan PBJ', 'Kejelasan penyampaian materi dan demonstrasi aplikasi ujian', 'Kemampuan komunikasi pengawas ujian', 'Kecepatan dan ketepatan penanganan kendala teknis', 'Integritas Pengawas dalam pelaksanaan ujian (tidak meminta atau menerima pembayaran/fasilitas tambahan diluar ketentuan)']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                    self::question("[Catatan Untuk Pengawas (Diisi apabila terdapat catatan)]\nNama Pengawas", 'textarea', false),
                    self::question("[Catatan Untuk Pengawas (Diisi apabila terdapat catatan)]\nCatatan terkait Pengawas (jika ada)", 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Sarana & Prasarana Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kesiapan dan kualitas sarana serta prasarana pendukung pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda, termasuk penggunaan sistem informasi, aplikasi ujian, dan pemenuhan kebutuhan teknis selama ujian berlangsung.', [
                    self::rating('sarpras', 'Sarana dan Prasarana Ujian'),
                    self::suggestions('sarpras', 'Saran untuk perbaikan sarana dan prasarana Ujian:', ['Kesiapan sistem informasi/aplikasi pendukung ujian (antara lain, Zoom)', 'Keandalan sistem informasi/aplikasi selama pelaksanaan ujian', 'Kemudahan pemenuhan sarana dan prasarana ujian  (Tempat Uji Kompetensi) sesuai ketentuan']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Materi Uji Kompetensi', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas Materi Uji Kompetensi. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama ujian, termasuk laporan kejelasan, relevansi, dan kesesuaian materi dengan kompetensi yang diujikan.', [
                    self::rating('materi', 'Materi Uji Kompetensi'),
                    self::suggestions('materi', 'Saran untuk perbaikan Materi Uji Kompetensi:', ['Kesesuaian modul dan regulasi yang boleh digunakan dalam ujian', 'Pengawasan terhadap kepatuhan peserta terhadap ketentuan (misalnya tidak boleh membawa soal/contoh soal ke ruang ujian)']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
            ],
        ];
    }

    /**
     * @return array{name: string, description: string, sections: list<array<string, mixed>>}
     */
    private static function timLayanan(): array
    {
        return [
            'name' => 'Kuesioner Tim Layanan Non Level 1',
            'description' => "Halo, Tim Layanan LKPP! 👋\nTerima kasih atas dukungan dan layanan yang telah diberikan dalam penyelenggaraan uji kompetensi. Kuesioner ini bertujuan untuk memperoleh umpan balik sebagai bagian dari proses evaluasi dan penjaminan mutu layanan sertifikasi kompetensi.\nMohon mengisi kuesioner ini secara objektif berdasarkan pengalaman selama mendukung pelaksanaan uji kompetensi. Masukan yang diberikan akan menjadi dasar dalam upaya peningkatan kualitas layanan dan proses kerja ke depan.\nTerima kasih atas kontribusi Anda.",
            'sections' => [
                self::section('Identitas Pelaksanaan Ujian', '', [
                    self::identity('Skema Uji Kompetensi', 'radio', ['Perpindahan Jabatan JFPPBJ', 'Kenaikan Jenjang Muda JFPPBJ', 'Kenaikan Jenjang Madya JFPPBJ', 'PPK Tipe B', 'PPK Tipe A', 'Pokja Pemilihan Umum', 'Pokja Pemilihan Khusus', 'Kepala UKPBJ']),
                    self::question('Periode/Batch Pelaksanaan Ujian', 'text', true),
                    self::identity('Lokasi Pelaksanaan Ujian', 'radio', ['Online', 'Offline']),
                    self::identity('Tanggal Mulai Pelaksanaan Ujian', 'date'),
                    self::question('Tanggal Selesai Pelaksanaan Ujian', 'date', true),
                ]),
                self::section('Penilaian Terhadap Pendaftaran Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas layanan pendaftaran ujian. Mohon berikan penilaian yang objektif sesuai dengan pengalaman Anda selama proses pendaftaran, mulai dari penerimaan informasi, pemenuhan persyaratan, hingga penyelesaian pendaftaran ujian.', [
                    self::rating('pendaftaran', 'Pendaftaran Ujian'),
                    self::suggestions('pendaftaran', 'Saran perbaikan pada tahap pendaftaran ujian:', ['Ketepatan waktu penyampaian dokumen pendaftaran', 'Pengumpulan bukti portofolio peserta', 'Kesesuaian bukti portofolio yang disampaikan dengan persyaratan', 'Kelengkapan administrasi pendaftaran', 'Tindak lanjut perbaikan dokumen pendaftaran dan portofolio']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Pelaksanaan Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama pelaksanaan ujian, termasuk pelaksanaan tata tertib, dukungan petugas, serta penanganan kendala yang mungkin terjadi selama ujian berlangsung.', [
                    self::rating('pelaksanaan', 'Pelaksanaan Ujian'),
                    self::suggestions('pelaksanaan', 'Saran perbaikan pada tahap pelaksanaan ujian:', ['Kesesuaian waktu pelaksanaan ujian dengan jadwal yang telah ditetapkan', 'Kejelasan informasi dan koordinasi pelaksanaan ujian dari Tim Layanan LKPP', 'Kecepatan respons Tim Layanan LKPP dalam memberikan bantuan dan klarifikasi', 'Dukungan Tim Layanan LKPP dalam penyelesaian kendala pelaksanaan ujian', 'Kejelasan pembagian peran dan tanggung jawab para pihak dalam pelaksanaan ujian', 'Ketersediaan identitas peserta']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Materi Uji Kompetensi', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas Materi Uji Kompetensi. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama ujian, termasuk laporan kejelasan, relevansi, dan kesesuaian materi dengan kompetensi yang diujikan.', [
                    self::rating('materi', 'Materi Uji Kompetensi'),
                    self::suggestions('materi', 'Saran untuk perbaikan Materi Uji Kompetensi:', ['Ketepatan waktu penyampaian Materi Uji Kompetensi (paling lambat H-3 hari kerja sebelum pelaksanaan ujian)', 'Kesesuaian berkas Materi Uji Kompetensi (MUK) dengan skema sertifikasi', 'Kelengkapan perangkat Materi Uji Kompetensi yang digunakan', 'Kecukupan waktu pelaksanaan asesmen']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                ]),
                self::section('Penilaian Terhadap Asesor Kompetensi', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan asesmen oleh Asesor Kompetensi. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama proses asesmen, termasuk aspek komunikasi, profesionalisme, pemberian umpan balik, dan pelaksanaan asesmen terhadap Asesor.', [
                    self::question('Nama Asesor', 'textarea', true),
                    self::rating('asesor', 'Asesor Kompetensi'),
                    self::suggestions('asesor', 'Saran untuk perbaikan Asesor Kompetensi:', ['Ketepatan waktu kehadiran asesor dalam pelaksanaan asesmen', 'Kelengkapan dan keterbacaan catatan hasil asesmen pada lembar MUK', 'Ketepatan waktu penyampaian berkas hasil asesmen (misalnya lembar MUK dan dokumen pendukung lainnya)', 'Penampilan asesor antara lain berpakaian rapi, bersikap sopan, dan menjaga etika selama asesmen', 'Integritas asesor dalam pelaksanaan asesmen', 'Kerahasiaan hasil asesmen dan pengelolaan dokumen asesmen']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                    self::question("[Catatan Untuk Asesor (Diisi apabila terdapat catatan)]\nCatatan terkait Asesor (jika ada)", 'textarea', false),
                    self::question('Apakah pada periode uji kompetensi ini terdapat lebih dari satu Asesor Kompetensi yang ditugaskan?', 'radio', true, ['Ya, terdapat lebih dari satu Asesor bertugas', 'Tidak, hanya satu Asesor yang bertugas']),
                ]),
                ...self::additionalAssessorSections(),
                self::section('Penilaian Terhadap Pengawas Ujian', 'Penilaian pada bagian ini digunakan untuk mengevaluasi kualitas pelaksanaan tugas Pengawas Ujian. Mohon berikan penilaian secara objektif berdasarkan pengalaman Anda selama mengikuti ujian, termasuk aspek komunikasi, penyampaian informasi, pengawasan pelaksanaan ujian, serta penanganan kendala yang terjadi selama ujian berlangsung.', [
                    self::rating('pengawas', 'Pengawas Ujian'),
                    self::suggestions('pengawas', 'Saran untuk perbaikan Pengawas Ujian:', ['Pemeriksaan identitas peserta sertifikasi', 'Pemeriksaan buku regulasi/modul pelatihan PBJ  (Khusus ujian Offline)', 'Kejelasan penyampaian materi dan demonstrasi aplikasi ujian', 'Penampilan pengawas antara lain berpakaian rapi, bersikap sopan, dan menjaga etika selama ujian', 'Ketepatan waktu kehadiran Pengawas dalam pelaksanaan ujian', 'Kemampuan komunikasi pengawas ujian', 'Pengaturan dan verifikasi posisi kamera peserta sertifikasi', 'Kecepatan dan ketepatan penanganan kendala teknis', 'Pengawasan penerapan tata tertib ujian', 'Integritas Pengawas dalam pelaksanaan ujian (tidak meminta atau menerima pembayaran/fasilitas tambahan diluar ketentuan)', 'Kelengkapan dan keterbacaan catatan/berita acara hasil ujian', 'Ketepatan waktu penyampaian catatan/berita acara hasil ujian']),
                    self::question('Berdasarkan aspek yang Anda pilih pada bagian saran perbaikan, mohon jelaskan kendala, pengalaman, atau masukan yang mendasari penilaian tersebut:', 'textarea', false),
                    self::question("[Catatan Untuk Pengawas (Diisi apabila terdapat catatan)] \nNama Pengawas", 'textarea', false),
                    self::question("[Catatan Untuk Pengawas (Diisi apabila terdapat catatan)]\nCatatan terkait Pengawas (jika ada)", 'textarea', false),
                ]),
            ],
        ];
    }

    /**
     * Blok penilaian asesor ke-2 s.d. ke-16 pada kuesioner Tim Layanan. Di Google Form blok ini hanya
     * muncul bila ada asesor lain, sehingga tidak wajib diisi. Nilainya digabung dengan asesor pertama.
     *
     * @return list<array{title: string, description: string, questions: list<array<string, mixed>>}>
     */
    private static function additionalAssessorSections(): array
    {
        $sections = [];
        for ($assessor = 2; $assessor <= self::MAX_ASSESSORS; $assessor++) {
            $questions = [
                self::question("Nama Asesor [{$assessor}]", 'textarea', false),
                [...self::rating('asesor', 'Asesor Kompetensi'), 'required' => false],
                [...self::suggestions('asesor', 'Saran untuk perbaikan Asesor Kompetensi:', self::TIM_LAYANAN_ASSESSOR_SUGGESTIONS), 'required' => false],
                self::question(self::REASON, 'textarea', false),
                self::question("[Catatan Untuk Asesor (Diisi apabila terdapat catatan)]\nCatatan terkait Asesor (jika ada)", 'textarea', false),
            ];
            if ($assessor < self::MAX_ASSESSORS) {
                $questions[] = self::question('Apakah terdapat Asesor Kompetensi lainnya?', 'radio', false, ['Ya', 'Tidak']);
            }

            $sections[] = self::section(
                "Penilaian Terhadap Asesor Kompetensi [{$assessor}]",
                'Diisi apabila terdapat lebih dari satu Asesor Kompetensi yang bertugas pada periode uji kompetensi ini.',
                $questions,
            );
        }

        return $sections;
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     * @return array{title: string, description: string, questions: list<array<string, mixed>>}
     */
    private static function section(string $title, string $description, array $questions): array
    {
        return ['title' => trim($title), 'description' => trim($description), 'questions' => $questions];
    }

    /**
     * Kolom identitas yang disimpan sebagai data responden/pelaksanaan (bukan butir pertanyaan).
     *
     * @param  list<string>  $options
     * @return array<string, mixed>
     */
    private static function identity(string $label, string $type, array $options = [], bool $allowOther = false): array
    {
        return [...self::question($label, $type, true, $options), 'identity' => true, 'allow_other' => $allowOther];
    }

    /**
     * Penilaian aspek skala 1–4 (dinilai: rata-rata ÷ 4).
     *
     * @return array<string, mixed>
     */
    private static function rating(string $aspect, string $label): array
    {
        return [
            ...self::question($label, 'linear_scale', true),
            'cluster' => $aspect,
            'item' => (string) self::ASPECTS[$aspect]['number'],
            'scoring' => SurveyCluster::SCORING_SCALE,
        ];
    }

    /**
     * Pilihan saran perbaikan aspek (tidak dinilai; frekuensi tiap pilihan).
     *
     * @param  list<string>  $options
     * @return array<string, mixed>
     */
    private static function suggestions(string $aspect, string $label, array $options): array
    {
        return [
            ...self::question($label, 'checkbox', true, $options),
            'cluster' => $aspect,
            'item' => self::ASPECTS[$aspect]['number'].'a',
            'scoring' => SurveyCluster::SCORING_INFO,
        ];
    }

    /**
     * Pernyataan Self Declare Asesor (Ya/Tidak, dinilai: % jawaban sesuai harapan).
     *
     * @return array<string, mixed>
     */
    private static function declaration(int $number, string $label, string $expected): array
    {
        return [
            ...self::question($label, 'radio', true, ['Ya', 'Tidak']),
            'cluster' => 'self_declare',
            'item' => 'SD'.$number,
            'scoring' => SurveyCluster::SCORING_YES_NO,
            'expected' => $expected,
        ];
    }

    /**
     * Butir informasi pada aspek (sebaran jawaban, tidak dinilai).
     *
     * @param  list<string>  $options
     * @return array<string, mixed>
     */
    private static function information(string $aspect, int $number, string $label, array $options): array
    {
        return [
            ...self::question($label, 'radio', true, $options),
            'cluster' => $aspect,
            'item' => self::ASPECTS[$aspect]['number'].chr(97 + $number),
            'scoring' => SurveyCluster::SCORING_INFO,
        ];
    }

    /**
     * @param  list<string>  $options
     * @return array{label: string, type: string, required: bool, options: list<string>, allow_other: bool, identity: bool, cluster: string|null, item: string|null, scoring: string|null, expected: string|null}
     */
    private static function question(string $label, string $type, bool $required, array $options = []): array
    {
        return [
            'label' => trim($label),
            'type' => $type,
            'required' => $required,
            'options' => $options,
            'allow_other' => false,
            'identity' => false,
            'cluster' => null,
            'item' => null,
            'scoring' => null,
            'expected' => null,
        ];
    }
}
