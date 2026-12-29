<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Definisi kuesioner Level 1 untuk Peserta, PUK (pelaksana), dan Pengawas sesuai Google Form LKPP
 * "Kuesioner Peserta Sertifikasi Kompetensi PBJ Level-1", "Kuesioner untuk Pelaksana Uji", dan
 * "Kuesioner untuk Pengawas Ujian". Redaksi pertanyaan mengikuti Google Form agar hasil ekspornya
 * dapat diimpor ke template yang sama; tiap baris kisi menjadi satu pertanyaan seperti kolom ekspornya.
 *
 * Data pelaksanaan dan identitas responden tidak diulang sebagai pertanyaan karena diisi pada halaman
 * identitas portal. Kluster tiap pertanyaan ditentukan otomatis dari katalog LevelOneClusterCatalog.
 *
 * @phpstan-type Question array{code?: string, label: string, type: string, is_required: bool, help_text?: string, config?: array<string, mixed>, options?: list<array{label: string}>}
 * @phpstan-type Form array{name: string, description: string, sections: list<array{title: string, description: string, questions: list<Question>}>}
 */
final class LevelOneForms
{
    /** Kode pertanyaan kelulusan yang menentukan tampil/tidaknya bagian "Peserta yang Tidak Lulus". */
    public const PASSED_QUESTION_CODE = 'L1-LULUS';

    private const AGREEMENT_LABELS = ['Sangat Tidak Setuju', 'Tidak Setuju', 'Setuju', 'Sangat Setuju'];

    private const AGREEMENT_GUIDE = 'Saudara diharapkan untuk mengisi setiap pernyataan dengan jujur sesuai dengan kondisi yang dialami. Kemudian saudara dapat memilih jawaban sesuai dengan skala yang telah diberikan. Perlu diingat bahwa semua jawaban yang saudara berikan bersifat rahasia, tidak ada jawaban benar atau salah untuk pernyataan-pernyataan di bawah ini.<br>1: Sangat Tidak Setuju · 2: Tidak Setuju · 3: Setuju · 4: Sangat Setuju';

    private const NOTE_WHEN_NO = 'Apabila pilihan "tidak" mohon dapat menambahkan catatan';

    private const NOTE_WHEN_YES = 'Apabila pilihan "iya" mohon dapat menambahkan catatan';

    /**
     * @return array<string, Form>
     */
    public static function definitions(): array
    {
        return [
            RespondentType::PESERTA => self::peserta(),
            RespondentType::PELAKSANA => self::pelaksana(),
            RespondentType::PENGAWAS => self::pengawas(),
        ];
    }

    /**
     * @return Form
     */
    private static function peserta(): array
    {
        $onlyWhenFailed = [
            ConditionalQuestion::CONFIG_QUESTION => self::PASSED_QUESTION_CODE,
            ConditionalQuestion::CONFIG_ANSWER => 'Tidak',
        ];

        return [
            'name' => 'Kuesioner Peserta Level 1',
            'description' => 'Yth. Bapak/Ibu Peserta Sertifikasi. Mohon kesediaan Bapak/Ibu dapat memberikan penilaian pernyataan yang kami ajukan dengan memilih pada kolom yang telah disediakan sebagai bahan perbaikan untuk pelaksanaan Uji Kompetensi PBJ Level-1 selanjutnya.',
            'sections' => [
                self::section('Penilaian terhadap Pendaftaran Ujian', 'Silahkan diisi dengan penilaian terhadap pendaftaran ujian', [
                    self::choice('Peserta membuat akun dan mendaftar Ujian pada portal ppsdm.lkpp.go.id secara mandiri'),
                    self::choice('Aplikasi pembuatan akun dan pendaftaran Ujian mudah digunakan (user friendly)'),
                    self::choice('Peserta mengalami kendala saat membuat akun dan mendaftar Ujian'),
                    self::choice('Peserta telah mengisi Data Diri (Nama, NIP, NIK) dan foto dengan benar dan valid'),
                    self::choice('Peserta telah menyimpan informasi akun (username dan password) ppsdm.lkpp.go.id'),
                    self::choice('Persyaratan mengikuti Uji Kompetensi Level-1 PBJ mudah dipenuhi'),
                ]),
                self::section('Penilaian terhadap Pelaksana Uji Kompetensi', 'Silahkan diisi dengan penilaian terhadap Pelaksana Uji Kompetensi', [
                    self::choice('Pelaksana Uji Kompetensi membantu Peserta untuk membuat akun dan mendaftarkan Ujian pada portal ppsdm.lkpp.go.id'),
                    self::choice('Pelaksana Uji Kompetensi sigap membantu apabila Peserta mengalami kendala saat pembuatan akun dan/atau pendaftaran Ujian'),
                    self::choice('Pelaksana Uji Kompetensi telah memberikan informasi akun (username dan password) ppsdm.lkpp.go.id kepada Peserta Sertifikasi'),
                    self::choice('Pelaksana Uji Kompetensi menginformasikan kelengkapan dokumen persyaratan dan Tata Tertib mengikuti Ujian'),
                    self::choice('Pelaksana Uji Kompetensi menginformasikan bahwa Ujian diperbolehkan untuk membuka Buku Regulasi dan Modul Pelatihan Pengadaan Barang/Jasa, tidak termasuk contoh soal'),
                    self::choice('Pelaksana Uji Kompetensi menginformasikan bahwa Peserta Sertifikasi wajib membawa Asli Identitas Diri'),
                    self::choice('Pelaksana Uji Kompetensi menjanjikan kelulusan untuk penyelenggaraan Ujian saat ini'),
                ]),
                self::section('Penilaian terhadap Pengawas Ujian', 'Silahkan Bapak atau Ibu melakukan penilaian terhadap Pengawas Ujian', [
                    self::choiceWithNote('Presentasi dan Demo Aplikasi yang disampaikan Pengawas Ujian mudah dipahami', self::NOTE_WHEN_NO),
                    self::choiceWithNote('Pengawas Ujian memeriksa Regulasi dan Modul Pelatihan Pengadaan Barang/Jasa yang dibawa Peserta Sertifikasi', self::NOTE_WHEN_NO),
                    self::choiceWithNote('Pengawas Ujian memeriksa Asli Identitas Diri Peserta Sertifikasi', self::NOTE_WHEN_NO),
                    self::choiceWithNote('Pengawas Ujian mampu berinteraksi (komunikatif) dengan Peserta Sertifikasi', self::NOTE_WHEN_NO),
                    self::choiceWithNote('Pengawas ujian sering memainkan gadget pada saat ujian berlangsung (selama 2 jam pelaksanaan ujian).', self::NOTE_WHEN_YES),
                    self::choiceWithNote('Pengawas Ujian cepat tanggap memberikan solusi ketika terjadi error/hambatan', self::NOTE_WHEN_NO),
                    self::choiceWithNote('Pengawas Ujian memastikan Peserta Sertifikasi mematuhi Tata Tertib', self::NOTE_WHEN_NO),
                ]),
                self::section('Penilaian terhadap Sarana dan Prasarana Ujian', 'Silahkan Bapak atau Ibu melakukan penilaian terhadap sarana dan prasarana ujian', [
                    self::choice('Sarana utama (ruangan, komputer/laptop, mouse) telah memadai'),
                    self::choice('Sarana pendukung (proyektor, meja, kursi, pendingin ruangan) telah memadai'),
                    self::choice('Tempat Uji Kompetensi Level-1 bersih dan nyaman'),
                    [
                        'code' => self::PASSED_QUESTION_CODE,
                        ...self::choice('Apakah Anda lulus dalam uji kompetensi sertifikasi PBJP Level-1?', ['Ya', 'Tidak']),
                    ],
                ]),
                self::section('Peserta yang Tidak Lulus Ujian', self::AGREEMENT_GUIDE, array_map(
                    static fn (array $question): array => [...$question, 'config' => [...($question['config'] ?? []), ...$onlyWhenFailed]],
                    [
                        self::agreement('Meskipun saya tidak lulus, saya akan semangat mengikuti ujian berikutnya'),
                        self::agreement('Menurut saya dengan mengikuti pembelajaran mandiri saya akan lulus ujian.'),
                        self::agreement('Menurut saya, jika mengikuti pelatihan saya akan lulus ujian berikutnya.'),
                        self::choice('Saya sudah optimal dalam: [Persiapan Ujian]', self::AGREEMENT_LABELS),
                        self::choice('Saya sudah optimal dalam: [Mempelajari Modul/ Bahan ajar pelatihan PBJP]', self::AGREEMENT_LABELS),
                        self::choice('Saya sudah optimal dalam: [Mempelajari Peraturan / Regulasi PBJP]', self::AGREEMENT_LABELS),
                        [
                            'label' => 'Menurut saya, faktor yang paling penting dalam menentukan kelulusan yaitu',
                            'type' => 'checkbox',
                            'is_required' => true,
                            'options' => self::options(['Persiapan Ujian', 'Pengalaman dalam bidang PBJP', 'Pelatihan dalam bidang PBJP', 'Belajar secara mandiri', 'Motivasi', 'Fokus']),
                            'config' => ['allow_other' => true],
                        ],
                    ],
                )),
                self::section('Penilaian terhadap Materi Uji Kompetensi', self::AGREEMENT_GUIDE, [
                    self::agreement('Membawa modul/regulasi membantu saya dalam menjawab soal-soal ujian.'),
                    self::agreement('Saya mengerjakan ujian dengan sungguh-sungguh.'),
                    self::agreement('Bahasa yang digunakan pada soal ujian dapat dimengerti'),
                    self::agreement('Waktu ujian (120 menit) yang diberikan mencukupi untuk menyelesaikan keseluruhan soal.'),
                    self::choice('Menurut saya, waktu ideal untuk menyelesaikan keseluruhan soal maksimal: [90 Menit]', self::AGREEMENT_LABELS),
                    self::choice('Menurut saya, waktu ideal untuk menyelesaikan keseluruhan soal maksimal: [150 Menit]', self::AGREEMENT_LABELS),
                    self::agreement('Pengalaman saya di bidang pengadaan membantu saya dalam menjawab soal.'),
                    self::agreement('Selama ujian berlangsung, saya menjawab soal dengan tenang.'),
                    self::agreement('Soal yang diujikan sesuai dengan materi yang diajarkan oleh fasilitator (pengajar) pelatihan (Apabila mengikuti pelatihan)', false),
                    self::agreement('Pelatihan yang saya ikuti membantu saya menjawab soal ujian (Apabila mengikuti pelatihan)', false),
                ]),
            ],
        ];
    }

    /**
     * @return Form
     */
    private static function pelaksana(): array
    {
        return [
            'name' => 'Kuesioner PUK Level 1',
            'description' => 'Yth. Bapak/Ibu Pelaksana Uji. Mohon kesediaan Bapak/Ibu dapat memberikan penilaian pernyataan yang kami ajukan dengan mengisi salah satu pada pilihan yang telah disediakan sebagai bahan perbaikan untuk pelaksanaan Uji Kompetensi Level-1 PBJ selanjutnya.',
            'sections' => [
                self::section('Pendapat Bapak/Ibu terhadap Pengawas Ujian', '', [
                    self::quality('Pengawas Ujian melakukan koordinasi dengan panitia dari Pelaksana Uji Kompetensi untuk persiapan pelaksanaan Uji Kompetensi Level-1 PBJ'),
                    self::quality('Pengawas Ujian melakukan pemeriksaan TUK paling lambat 1 (satu) hari sebelum pelaksanaan Uji Kompetensi Level-1 PBJ'),
                    self::quality('Pengawas Ujian datang ke lokasi ujian 15 (lima belas) menit sebelum pelaksanaan Uji Kompetensi Level-1 PBJ'),
                    self::quality('Pengawas Ujian memeriksa buku regulasi, modul pelatihan, serta identitas Peserta Sertifikasi'),
                    self::quality('Pengawas Ujian mampu berinteraksi (komunikatif) dengan Pelaksana Uji Kompetensi dan Peserta Sertifikasi'),
                    self::quality('Pengawas Ujian mematuhi tata tertib untuk tidak memainkan gadget (handphone, tablet, pemutar musik) pada saat Uji Kompetensi Level-1 PBJ berlangsung'),
                    self::quality('Pengawas Ujian tidak meminta pembayaran/fasilitas tambahan di luar ketentuan'),
                ]),
                self::section('Pendapat Bapak/Ibu terhadap Pelaksanaan Uji Kompetensi', '', [
                    self::quality('Informasi mengenai Uji Kompetensi Kompetensi Level-1 PBJ mudah ditemukan dan dipahami'),
                    self::quality('Staf LKPP bersikap baik dalam memberikan respon terhadap fasilitasi Uji Kompetensi'),
                    self::quality('Staf LKPP mudah dihubungi melalui telepon, email, maupun sarana komunikasi lainnya'),
                    self::quality('Ketentuan batas waktu Pelaksana Uji Kompetensi memeriksa persyaratan dan menyetujui Peserta Sertifikasi Kompetensi Level-1 yang memenuhi persyaratan paling lambat 3(tiga) hari sebelum tanggal pelaksanaan Uji Kompetensi sudah ideal dan tidak memberatkan'),
                    self::quality('Proses pengajuaan permohonan Uji Kompetensi Level-1 dan approval Peserta Sertifikasi melalui portal ppsdm.lkpp.go.id berfungsi dengan baik'),
                    self::quality('Pengajuan permohonan Uji Kompetensi Level-1 melalui portal ppsdm.lkpp.go.id mudah dilakukan'),
                    self::quality('Direktorat Sertifikasi Profesi telah memberikan pelayanan optimal dalam penyelenggaraan Uji Kompetensi Level-1 PBJ'),
                    ['label' => 'Masukan/Saran', 'type' => 'textarea', 'is_required' => false],
                ]),
            ],
        ];
    }

    /**
     * @return Form
     */
    private static function pengawas(): array
    {
        return [
            'name' => 'Kuesioner Pengawas Level 1',
            'description' => 'Yth. Pengawas Ujian Sertifikasi Kompetensi Level-1 PBJ. Mohon kesediaan Pengawas Ujian dapat memberikan penilaian sebagai bahan perbaikan untuk pelaksanaan Uji Kompetensi Level-1 PBJ selanjutnya.',
            'sections' => [
                self::section('Pendapat terhadap Pelaksanaan Uji Kompetensi Level-1 PBJ', '', [
                    self::choice('Pelaksana Uji Kompetensi komunikatif dan kooperatif dalam berkoordinasi terkait persiapan dan penyelenggaraan Uji Kompetensi Level-1 PBJ.'),
                    self::choice('Spesifikasi sarana dan prasarana telah sesuai dengan Lembar Kesiapan Sarana dan Prasarana yang terlampir dalam portal ppsdm.lkpp.go.id.', ['Ya', 'Tidak']),
                    self::choice('Layout ruang ujian dan jarak antar Peserta Sertifikasi sesuai dengan ketentuan (jarak antar Peserta Sertifikasi minimal 1 meter).', ['Ya', 'Tidak']),
                    self::choice('Pelaksana Uji Kompetensi menyiapkan Teknisi IT yang memadai pada saat persiapan dan pelaksanaan Uji Kompetensi Level-1.'),
                    self::choice('Terdapat kesalahan Nama, NIK, NIP/NRP atau Instansi pada Daftar Hadir.'),
                    self::choice('Terdapat perubahan TUK tanpa informasi sebelumnya ke Direktorat Sertifikasi Profesi.'),
                    self::choice('Terdapat kendala teknis pada Peserta Sertifikasi sehingga Uji Kompetensi Level-1 PBJ tidak dapat dilanjutkan.'),
                    self::choice('User Tambahan Waktu digunakan.'),
                    self::choice('Terdapat Informasi bahwa Pelaksana Uji Kompetensi menjanjikan kelulusan bagi Peserta Sertifikasi.'),
                    self::choice('Terdapat indikasi kecurangan pada saat pelaksanaan Uji Kompetensi Level-1 PBJ.'),
                    self::choice('Apakah ditemukan aplikasi yang berfungsi untuk melakukan koneksi secara remote, VNC dan/atau aplikasi sejenis lainnya?', ['Ya', 'Tidak']),
                ]),
            ],
        ];
    }

    /**
     * @param  list<Question>  $questions
     * @return array{title: string, description: string, questions: list<Question>}
     */
    private static function section(string $title, string $description, array $questions): array
    {
        return ['title' => $title, 'description' => $description, 'questions' => $questions];
    }

    /**
     * Drop-down Iya/Tidak pada Google Form; di portal ditampilkan sebagai pilihan ganda agar cukup sekali klik.
     *
     * @param  list<string>  $options
     * @return Question
     */
    private static function choice(string $label, array $options = ['Iya', 'Tidak']): array
    {
        return ['label' => $label, 'type' => 'radio', 'is_required' => true, 'options' => self::options($options)];
    }

    /**
     * Kotak centang Iya/Tidak dengan isian catatan.
     *
     * @return Question
     */
    private static function choiceWithNote(string $label, string $helpText): array
    {
        return [
            'label' => $label,
            'type' => 'checkbox',
            'is_required' => true,
            'help_text' => $helpText,
            'options' => self::options(['Iya', 'Tidak']),
            'config' => ['allow_other' => true, 'other_label' => 'Catatan', 'other_placeholder' => 'Tuliskan catatan…'],
        ];
    }

    /**
     * @return Question
     */
    private static function agreement(string $label, bool $isRequired = true): array
    {
        return [
            'label' => $label,
            'type' => 'linear_scale',
            'is_required' => $isRequired,
            'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju'],
        ];
    }

    /**
     * @return Question
     */
    private static function quality(string $label): array
    {
        return [
            'label' => $label,
            'type' => 'linear_scale',
            'is_required' => true,
            'help_text' => '1 = Kurang Sekali, 2 = Kurang, 3 = Cukup, 4 = Baik, 5 = Baik Sekali',
            'config' => ['scale_min' => 1, 'scale_max' => 5, 'min_label' => 'Kurang Sekali', 'max_label' => 'Baik Sekali'],
        ];
    }

    /**
     * @param  list<string>  $labels
     * @return list<array{label: string}>
     */
    private static function options(array $labels): array
    {
        return array_map(static fn (string $label): array => ['label' => $label], $labels);
    }
}
