<?php

declare(strict_types=1);

namespace App\Enums\Assessment;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Jenis Tempat Uji Kompetensi. Kodenya mengikuti kolom activities.jenis_tuk di Metabase dan
 * disimpan di assessment_sessions.delivery_mode. Jadwal lama masih dapat berisi "online"
 * (hanya diisi peserta) atau "ujian_daerah"; keduanya tidak ditawarkan untuk jadwal baru.
 */
enum TukType: string implements HasColor, HasLabel
{
    case Mandiri = 'tuk_mandiri';
    case SewaktuTerpusat = 'tuk_sewaktu_terpusat';
    case SewaktuTersebar = 'tuk_sewaktu_tersebar';

    private const LEGACY_LABELS = [
        'ujian_daerah' => 'Ujian Daerah',
        'online' => 'Online',
    ];

    public function getLabel(): string
    {
        return match ($this) {
            self::Mandiri => 'TUK Mandiri',
            self::SewaktuTerpusat => 'TUK Sewaktu Terpusat',
            self::SewaktuTersebar => 'TUK Sewaktu Tersebar',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Mandiri => 'success',
            self::SewaktuTerpusat => 'warning',
            self::SewaktuTersebar => 'info',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(static fn (self $type): string => $type->getLabel(), self::cases()),
        );
    }

    /**
     * @return array<string, string>
     */
    public static function optionsWithLegacy(): array
    {
        return [
            ...self::options(),
            ...array_map(static fn (string $label): string => "{$label} (data lama)", self::LEGACY_LABELS),
        ];
    }

    public static function labelFor(?string $value): string
    {
        return self::tryFrom((string) $value)?->getLabel() ?? self::LEGACY_LABELS[$value] ?? 'Belum ditentukan';
    }

    public static function colorFor(?string $value): string
    {
        return self::tryFrom((string) $value)?->getColor() ?? 'gray';
    }

    /**
     * Peserta ujian dari tempat masing-masing, sehingga memakai template dan tim kendala daring.
     */
    public static function isOnline(?string $value): bool
    {
        return in_array($value, self::onlineValues(), true);
    }

    /**
     * Jenis TUK yang setara, agar jadwal lama ("online"/"ujian_daerah") tetap menemukan template yang sesuai.
     *
     * @return list<string>
     */
    public static function equivalentsOf(?string $value): array
    {
        return match (true) {
            self::tryFrom((string) $value) !== null => [(string) $value],
            self::isOnline($value) => [self::SewaktuTersebar->value],
            default => [self::Mandiri->value, self::SewaktuTerpusat->value],
        };
    }

    /**
     * @return list<string>
     */
    public static function onlineValues(): array
    {
        return [self::SewaktuTersebar->value, 'online'];
    }
}
