<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pengelompokan butir kuesioner PUK (Penyelenggara / Pelaksana Uji Kompetensi) Level 1
 * ke dalam kluster, mengikuti sheet "PUK" pada workbook
 * "REKAP OLAH HASIL KUESIONER + OLAH SKM.xlsx".
 *
 * Nilai kluster = rata-rata dari rata-rata butir pada kluster tersebut dibagi 5
 * (contoh: Pengawas = ((F6+F12+...+F42)/7)/5), disajikan sebagai skala 0–100.
 */
final class PukLevelOneClusters
{
    public const LEVEL_CODE = 'level_1';

    public const SCALE_MAX = 5;

    /**
     * @return array<string, string>
     */
    public static function clusters(): array
    {
        return [
            'pengawas' => 'Pengawas Ujian',
            'tata_kelola' => 'Tata Kelola',
            'sistem' => 'Sistem',
        ];
    }

    /**
     * Butir sesuai urutan nomor pada sheet "PUK".
     *
     * @return list<array{number: int, cluster: string, label: string}>
     */
    public static function items(): array
    {
        return [
            ['number' => 1, 'cluster' => 'pengawas', 'label' => 'Pengawas Ujian melakukan koordinasi dengan panitia dari Pelaksana Uji Kompetensi untuk persiapan pelaksanaan Uji Kompetensi Level-1 PBJ'],
            ['number' => 2, 'cluster' => 'pengawas', 'label' => 'Pengawas Ujian melakukan pemeriksaan TUK paling lambat 1 (satu) hari sebelum pelaksanaan Uji Kompetensi Level-1 PBJ'],
            ['number' => 3, 'cluster' => 'pengawas', 'label' => 'Pengawas Ujian datang ke lokasi ujian 15 (lima belas) menit sebelum pelaksanaan Uji Kompetensi Level-1 PBJ'],
            ['number' => 4, 'cluster' => 'pengawas', 'label' => 'Pengawas Ujian memeriksa buku regulasi, modul pelatihan, serta identitas Peserta Sertifikasi'],
            ['number' => 5, 'cluster' => 'pengawas', 'label' => 'Pengawas Ujian mampu berinteraksi (komunikatif) dengan Pelaksana Uji Kompetensi dan Peserta Sertifikasi'],
            ['number' => 6, 'cluster' => 'pengawas', 'label' => 'Pengawas Ujian mematuhi tata tertib untuk tidak memainkan gadget (handphone, tablet, pemutar musik) pada saat Uji Kompetensi Level-1 PBJ berlangsung'],
            ['number' => 7, 'cluster' => 'pengawas', 'label' => 'Pengawas Ujian tidak meminta pembayaran/fasilitas tambahan di luar ketentuan'],
            ['number' => 8, 'cluster' => 'tata_kelola', 'label' => 'Informasi mengenai Uji Kompetensi Level-1 PBJ mudah ditemukan dan dipahami'],
            ['number' => 9, 'cluster' => 'tata_kelola', 'label' => 'Staf LKPP bersikap baik dalam memberikan respon terhadap fasilitasi Uji Kompetensi'],
            ['number' => 10, 'cluster' => 'tata_kelola', 'label' => 'Staf LKPP mudah dihubungi melalui telepon, email, maupun sarana komunikasi lainnya'],
            ['number' => 11, 'cluster' => 'tata_kelola', 'label' => 'Ketentuan batas waktu Pelaksana Uji Kompetensi memeriksa persyaratan dan menyetujui Peserta Sertifikasi Kompetensi Level-1 yang memenuhi persyaratan paling lambat 3 (tiga) hari sebelum tanggal pelaksanaan Uji Kompetensi sudah ideal dan tidak memberatkan'],
            ['number' => 12, 'cluster' => 'sistem', 'label' => 'Proses pengajuan permohonan Uji Kompetensi Level-1 dan approval Peserta Sertifikasi melalui portal ppsdm.lkpp.go.id berfungsi dengan baik'],
            ['number' => 13, 'cluster' => 'sistem', 'label' => 'Pengajuan permohonan Uji Kompetensi Level-1 melalui portal ppsdm.lkpp.go.id mudah dilakukan'],
            ['number' => 14, 'cluster' => 'tata_kelola', 'label' => 'Direktorat Sertifikasi Profesi telah memberikan pelayanan optimal dalam penyelenggaraan Uji Kompetensi Level-1 PBJ'],
        ];
    }

    /**
     * @return array{number: int, cluster: string, label: string}|null
     */
    public static function match(string $questionLabel): ?array
    {
        return QuestionLabelMatcher::match($questionLabel, self::items());
    }
}
