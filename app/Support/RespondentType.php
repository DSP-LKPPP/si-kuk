<?php

declare(strict_types=1);

namespace App\Support;

use Filament\Support\Icons\Heroicon;

/**
 * Jenis responden kuesioner (kolom respondent_type / audience). Satu sumber daftar dan label
 * untuk pilihan form, filter, validasi, dan laporan.
 */
final class RespondentType
{
    public const PESERTA = 'peserta';

    public const PENGAWAS = 'pengawas';

    public const PELAKSANA = 'pelaksana';

    public const ASESOR = 'asesor';

    public const TIM_LAYANAN = 'tim_layanan';

    /** @var array<string, string> */
    public const LABELS = [
        self::PESERTA => 'Peserta',
        self::PENGAWAS => 'Pengawas',
        self::PELAKSANA => 'Penyelenggara',
        self::ASESOR => 'Asesor',
        self::TIM_LAYANAN => 'Tim Layanan',
    ];

    /** Label panjang untuk pilihan "Diisi oleh". @var array<string, string> */
    public const FORM_LABELS = [
        self::PESERTA => 'Peserta',
        self::PENGAWAS => 'Pengawas',
        self::PELAKSANA => 'Penyelenggara / Pelaksana (PUK)',
        self::ASESOR => 'Asesor Kompetensi',
        self::TIM_LAYANAN => 'Tim Layanan LKPP',
    ];

    /** Jenis responden yang dipakai kuesioner Level 1. @var list<string> */
    public const LEVEL_ONE = [self::PESERTA, self::PENGAWAS, self::PELAKSANA];

    /** Petugas yang hanya mengakses jadwal yang ditugaskan kepadanya. @var list<string> */
    public const ASSIGNED_STAFF = [self::PENGAWAS, self::PELAKSANA, self::ASESOR];

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_keys(self::LABELS);
    }

    public static function isValid(?string $type): bool
    {
        return $type !== null && array_key_exists($type, self::LABELS);
    }

    public static function label(?string $type): string
    {
        return self::LABELS[$type] ?? (string) $type;
    }

    /**
     * Ikon yang sama di daftar template, daftar kluster, dan pilihan pengisi.
     */
    public static function icon(?string $type): Heroicon
    {
        return match ($type) {
            self::PENGAWAS => Heroicon::OutlinedEye,
            self::PELAKSANA => Heroicon::OutlinedBuildingOffice2,
            self::ASESOR => Heroicon::OutlinedClipboardDocumentCheck,
            self::TIM_LAYANAN => Heroicon::OutlinedLifebuoy,
            default => Heroicon::OutlinedAcademicCap,
        };
    }

    /**
     * Aturan validasi Laravel "in:...".
     */
    public static function rule(): string
    {
        return 'in:'.implode(',', self::values());
    }
}
