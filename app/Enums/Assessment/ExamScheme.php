<?php

declare(strict_types=1);

namespace App\Enums\Assessment;

use App\Support\LevelOneClusterCatalog;
use App\Support\NonLevelOneClusterCatalog;
use Filament\Support\Contracts\HasLabel;

/**
 * Skema ujian sesuai kode di Metabase (activities.exam_config_id). Setiap skema memakai
 * kuesioner dari salah satu level kuesioner: Level 1 atau Non Level 1.
 */
enum ExamScheme: string implements HasLabel
{
    case LevelOne = 'TU01';
    case PengelolaMuda = 'SK07';
    case PengelolaMadya = 'SK08';
    case Pokja = 'SK09';
    case Ppk = 'SK10';
    case PejabatPengadaan = 'SK11';
    case PpkTipeC = 'SK12';

    public function getLabel(): string
    {
        return match ($this) {
            self::LevelOne => 'Level 1',
            self::PengelolaMuda => 'Penjenjangan Pengelola PBJ Muda',
            self::PengelolaMadya => 'Penjenjangan Pengelola PBJ Madya',
            self::Pokja => 'Okupasi Pokja',
            self::Ppk => 'PPK',
            self::PejabatPengadaan => 'Pejabat Pengadaan',
            self::PpkTipeC => 'PPK Tipe C',
        };
    }

    /** Label ringkas untuk tab. */
    public function getShortLabel(): string
    {
        return match ($this) {
            self::PengelolaMuda => 'Pengelola PBJ Muda',
            self::PengelolaMadya => 'Pengelola PBJ Madya',
            default => $this->getLabel(),
        };
    }

    public function levelCode(): string
    {
        return $this === self::LevelOne ? LevelOneClusterCatalog::LEVEL_CODE : NonLevelOneClusterCatalog::LEVEL_CODE;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(
            static fn (self $scheme): array => ['value' => $scheme->value, 'label' => $scheme->getLabel()],
            self::cases(),
        ), 'label', 'value');
    }

    public static function labelFor(?string $code): string
    {
        return blank($code) ? 'Belum ditentukan' : (self::tryFrom($code)?->getLabel() ?? "Skema {$code}");
    }
}
