<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pengelompokan butir kuesioner Pengawas Ujian Level 1 ke dalam kluster, mengikuti sheet
 * "PENGAWAS" pada workbook "REKAP OLAH HASIL KUESIONER + OLAH SKM.xlsx".
 *
 * Tiap butir dijawab Ya/Tidak. Simpulan butir = persentase jawaban yang diharapkan:
 * "Ya" untuk butir positif (1–4) dan "Tidak" untuk butir temuan/pelanggaran (5–11).
 * Nilai kluster = rata-rata simpulan butir pada kluster tersebut (0–100).
 */
final class PengawasLevelOneClusters
{
    public const EXPECTED_YES = YesNoAnswer::YES;

    public const EXPECTED_NO = YesNoAnswer::NO;

    /**
     * @return array<string, string>
     */
    public static function clusters(): array
    {
        return [
            'pelaksana' => 'Pelaksana Uji Kompetensi',
            'level_1' => 'Level-1',
        ];
    }

    /**
     * Butir sesuai urutan nomor pada sheet "PENGAWAS".
     *
     * @return list<array{number: int, cluster: string, label: string, expected: string}>
     */
    public static function items(): array
    {
        return [
            ['number' => 1, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_YES, 'label' => 'Pelaksana Uji Kompetensi komunikatif dan kooperatif dalam berkoordinasi terkait persiapan dan penyelenggaraan Uji Kompetensi Level-1 PBJ.'],
            ['number' => 2, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_YES, 'label' => 'Spesifikasi sarana dan prasarana telah sesuai dengan Lembar Kesiapan Sarana dan Prasarana yang terlampir dalam portal ppsdm.lkpp.go.id.'],
            ['number' => 3, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_YES, 'label' => 'Layout ruang ujian dan jarak antar Peserta Sertifikasi sesuai dengan ketentuan (jarak antar Peserta Sertifikasi minimal 1 meter).'],
            ['number' => 4, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_YES, 'label' => 'Pelaksana Uji Kompetensi menyiapkan Teknisi IT yang memadai pada saat persiapan dan pelaksanaan Uji Kompetensi Level-1.'],
            ['number' => 5, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_NO, 'label' => 'Terdapat kesalahan Nama, NIK, NIP/NRP atau Instansi pada Daftar Hadir.'],
            ['number' => 6, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_NO, 'label' => 'Terdapat perubahan TUK tanpa informasi sebelumnya ke Direktorat Sertifikasi Profesi.'],
            ['number' => 7, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_NO, 'label' => 'Terdapat kendala teknis pada Peserta Sertifikasi sehingga Uji Kompetensi Level-1 PBJ tidak dapat dilanjutkan.'],
            ['number' => 8, 'cluster' => 'level_1', 'expected' => self::EXPECTED_NO, 'label' => 'User Tambahan Waktu digunakan.'],
            ['number' => 9, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_NO, 'label' => 'Terdapat indikasi kecurangan pada saat pelaksanaan Uji Kompetensi Level-1 PBJ.'],
            ['number' => 10, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_NO, 'label' => 'Terdapat Informasi bahwa Pelaksana Uji Kompetensi menjanjikan kelulusan bagi Peserta Sertifikasi.'],
            ['number' => 11, 'cluster' => 'pelaksana', 'expected' => self::EXPECTED_NO, 'label' => 'Apakah ditemukan aplikasi yang berfungsi untuk melakukan koneksi secara remote, VNC dan/atau aplikasi sejenis lainnya?'],
        ];
    }

    /**
     * @return array{number: int, cluster: string, label: string, expected: string}|null
     */
    public static function match(string $questionLabel): ?array
    {
        return QuestionLabelMatcher::match($questionLabel, self::items());
    }
}
