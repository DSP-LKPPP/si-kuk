<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pengelompokan butir kuesioner Peserta Sertifikasi Level 1 (Google Form "KUESIONER PESERTA
 * SERTIFIKASI KOMPETENSI PBJ LEVEL-1") ke dalam kluster, mengikuti sheet "PESERTA" pada workbook
 * "REKAP OLAH HASIL KUESIONER + OLAH SKM.xlsx".
 *
 * - Butir Ya/Tidak (Pendaftaran, Pelaksana, Pengawas, Sarana & Prasarana): simpulan = % jawaban
 *   yang diharapkan ("Iya" untuk butir positif, "Tidak" untuk butir temuan).
 * - Butir skala 1–4 (Peserta Tidak Lulus dan Materi, keduanya berkluster "Materi Uji Kompetensi"
 *   seperti kolom Kluster di Excel): rata-rata bobot; nilai kluster = rata-rata dari rata-rata
 *   butir ÷ 4.
 */
final class PesertaLevelOneClusters
{
    public const KIND_YES_NO = 'yes_no';

    public const KIND_SCALE = 'scale';

    public const SCALE_MAX = 4;

    /**
     * Skala setuju pada kisi (grid) Google Form, dipetakan ke bobot 1–4 seperti sheet "PESERTA".
     *
     * @var array<string, int>
     */
    public const AGREEMENT_WEIGHTS = [
        'sangat tidak setuju' => 1,
        'tidak setuju' => 2,
        'setuju' => 3,
        'sangat setuju' => 4,
    ];

    /**
     * Teks kolom "Kluster" pada sheet "PESERTA" yang berbeda dari nama kluster penilaiannya.
     *
     * @var array<string, string>
     */
    public const CLUSTER_LABEL_OVERRIDES = [
        'A5' => 'Sistem/ Pengawas Ujian/ Pelaksana Uji Kompetensi',
    ];

    /**
     * Butir kotak centang yang ditampilkan di rincian (sebaran jawaban) tanpa ikut dinilai.
     */
    public const FACTOR_QUESTION = 'Menurut saya, faktor yang paling penting dalam menentukan kelulusan yaitu';

    public const FACTOR_CLUSTER = 'materi';

    /**
     * @return array<string, string>
     */
    public static function clusters(): array
    {
        return [
            'sistem' => 'Sistem',
            'pedoman' => 'Pedoman/Tata Usaha',
            'pelaksana' => 'Pelaksana Uji Kompetensi',
            'pengawas' => 'Pengawas Ujian',
            'level_1' => 'Level-1',
            'materi' => 'Materi Uji Kompetensi',
        ];
    }

    /**
     * Butir sesuai urutan sheet "PESERTA". "code" = huruf aspek + nomor butir pada aspek tersebut.
     *
     * @return list<array{number: int, code: string, aspect: string, cluster: string, kind: string, expected?: string, label: string, aliases?: list<string>}>
     */
    public static function items(): array
    {
        $yes = YesNoAnswer::YES;
        $no = YesNoAnswer::NO;

        $definitions = [
            ['A', 'Pendaftaran Ujian', [
                ['sistem', $yes, 'Peserta membuat akun dan mendaftar Ujian pada portal ppsdm.lkpp.go.id secara mandiri'],
                ['sistem', $yes, 'Aplikasi pembuatan akun dan pendaftaran Ujian mudah digunakan (user friendly)'],
                ['sistem', $no, 'Peserta mengalami kendala saat membuat akun dan mendaftar Ujian'],
                ['sistem', $yes, 'Peserta telah mengisi Data Diri (Nama, NIP, NIK) dan foto dengan benar dan valid'],
                ['sistem', $yes, 'Peserta telah menyimpan informasi akun (username dan password) ppsdm.lkpp.go.id'],
                ['pedoman', $yes, 'Persyaratan mengikuti Uji Kompetensi Level-1 PBJ mudah dipenuhi'],
            ]],
            ['B', 'Pelaksana Uji Kompetensi', [
                ['pelaksana', $yes, 'Pelaksana Uji Kompetensi membantu Peserta untuk membuat akun dan mendaftarkan Ujian pada portal ppsdm.lkpp.go.id'],
                ['pelaksana', $yes, 'Pelaksana Uji Kompetensi sigap membantu apabila Peserta mengalami kendala saat pembuatan akun dan/atau pendaftaran Ujian'],
                ['pelaksana', $yes, 'Pelaksana Uji Kompetensi telah memberikan informasi akun (username dan password) ppsdm.lkpp.go.id kepada Peserta Sertifikasi'],
                ['pelaksana', $yes, 'Pelaksana Uji Kompetensi menginformasikan kelengkapan dokumen persyaratan dan Tata Tertib mengikuti Ujian'],
                ['pelaksana', $yes, 'Pelaksana Uji Kompetensi menginformasikan bahwa Ujian diperbolehkan untuk membuka Buku Regulasi dan Modul Pelatihan Pengadaan Barang/Jasa, tidak termasuk contoh soal'],
                ['pelaksana', $yes, 'Pelaksana Uji Kompetensi menginformasikan bahwa Peserta Sertifikasi wajib membawa Asli Identitas Diri'],
                ['pelaksana', $no, 'Pelaksana Uji Kompetensi menjanjikan kelulusan untuk penyelenggaraan Ujian saat ini'],
            ]],
            ['C', 'Pengawas Ujian', [
                ['pengawas', $yes, 'Presentasi dan Demo Aplikasi yang disampaikan Pengawas Ujian mudah dipahami'],
                ['pengawas', $yes, 'Pengawas Ujian memeriksa Regulasi dan Modul Pelatihan Pengadaan Barang/Jasa yang dibawa Peserta Sertifikasi'],
                ['pengawas', $yes, 'Pengawas Ujian memeriksa Asli Identitas Diri Peserta Sertifikasi'],
                ['pengawas', $yes, 'Pengawas Ujian mampu berinteraksi (komunikatif) dengan Peserta Sertifikasi'],
                ['pengawas', $no, 'Pengawas Ujian memainkan gadget pada saat Ujian berlangsung', ['Pengawas ujian sering memainkan gadget pada saat ujian berlangsung (selama 2 jam pelaksanaan ujian).']],
                ['pengawas', $yes, 'Pengawas Ujian cepat tanggap memberikan solusi ketika terjadi error/hambatan'],
                ['pengawas', $yes, 'Pengawas Ujian memastikan Peserta Sertifikasi mematuhi Tata Tertib'],
            ]],
            ['D', 'Sarana dan Prasarana Ujian', [
                ['pelaksana', $yes, 'Sarana utama (ruangan, komputer/laptop, mouse) telah memadai'],
                ['pelaksana', $yes, 'Sarana pendukung (proyektor, meja, kursi, pendingin ruangan) telah memadai'],
                ['pelaksana', $yes, 'Tempat Uji Kompetensi Level-1 bersih dan nyaman'],
                ['level_1', $yes, 'Apakah Anda lulus dalam uji kompetensi sertifikasi PBJP Level-1?'],
            ]],
            ['E', 'Peserta yang Tidak Lulus Ujian', [
                ['materi', null, 'Meskipun saya tidak lulus, saya akan semangat mengikuti ujian berikutnya'],
                ['materi', null, 'Menurut saya dengan mengikuti pembelajaran mandiri saya akan lulus ujian.'],
                ['materi', null, 'Menurut saya, jika mengikuti pelatihan saya akan lulus ujian berikutnya.'],
                ['materi', null, 'Saya sudah optimal dalam: [Persiapan Ujian]'],
                ['materi', null, 'Saya sudah optimal dalam: [Mempelajari Modul/ Bahan ajar pelatihan PBJP]'],
                ['materi', null, 'Saya sudah optimal dalam: [Mempelajari Peraturan / Regulasi PBJP]'],
            ]],
            ['F', 'Materi Uji Kompetensi', [
                ['materi', null, 'Membawa modul/regulasi membantu saya dalam menjawab soal-soal ujian.'],
                ['materi', null, 'Saya mengerjakan ujian dengan sungguh-sungguh.'],
                ['materi', null, 'Bahasa yang digunakan pada soal ujian dapat dimengerti'],
                ['materi', null, 'Waktu ujian (120 menit) yang diberikan mencukupi untuk menyelesaikan keseluruhan soal.'],
                ['materi', null, 'Menurut saya, waktu ideal untuk menyelesaikan keseluruhan soal maksimal: [90 Menit]'],
                ['materi', null, 'Menurut saya, waktu ideal untuk menyelesaikan keseluruhan soal maksimal: [150 Menit]'],
                ['materi', null, 'Pengalaman saya di bidang pengadaan membantu saya dalam menjawab soal.'],
                ['materi', null, 'Selama ujian berlangsung, saya menjawab soal dengan tenang.'],
                ['materi', null, 'Soal yang diujikan sesuai dengan materi yang diajarkan oleh fasilitator (pengajar) pelatihan (Apabila mengikuti pelatihan)'],
                ['materi', null, 'Pelatihan yang saya ikuti membantu saya menjawab soal ujian (Apabila mengikuti pelatihan)'],
            ]],
        ];

        $items = [];
        $number = 0;
        foreach ($definitions as [$letter, $aspect, $aspectItems]) {
            foreach ($aspectItems as $position => $definition) {
                [$cluster, $expected, $label] = $definition;
                $number++;

                $item = [
                    'number' => $number,
                    'code' => $letter.($position + 1),
                    'aspect' => $aspect,
                    'cluster' => $cluster,
                    'kind' => $expected === null ? self::KIND_SCALE : self::KIND_YES_NO,
                    'label' => $label,
                    'aliases' => $definition[3] ?? [],
                ];
                if ($expected !== null) {
                    $item['expected'] = $expected;
                }
                if (isset(self::CLUSTER_LABEL_OVERRIDES[$item['code']])) {
                    $item['cluster_label'] = self::CLUSTER_LABEL_OVERRIDES[$item['code']];
                }

                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @return array{number: int, code: string, aspect: string, cluster: string, kind: string, expected?: string, label: string, aliases?: list<string>}|null
     */
    public static function match(string $questionLabel): ?array
    {
        return QuestionLabelMatcher::match($questionLabel, self::items());
    }

    /**
     * Bobot 1–4 dari label skala setuju ("Setuju" = 3) atau angka ("3" = 3).
     */
    public static function agreementWeight(string $answerLabel): ?int
    {
        $answer = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $answerLabel)));

        if (is_numeric($answer)) {
            $weight = (int) round((float) $answer);

            return $weight >= 1 && $weight <= self::SCALE_MAX ? $weight : null;
        }

        return self::AGREEMENT_WEIGHTS[$answer] ?? null;
    }
}
