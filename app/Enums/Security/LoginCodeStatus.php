<?php

declare(strict_types=1);

namespace App\Enums\Security;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LoginCodeStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Used = 'used';
    case Locked = 'locked';
    case Expired = 'expired';
    case Replaced = 'replaced';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Masih berlaku',
            self::Used => 'Sudah dipakai',
            self::Locked => 'Hangus, salah 3 kali',
            self::Expired => 'Kedaluwarsa',
            self::Replaced => 'Diganti kode baru',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'info',
            self::Used => 'success',
            self::Locked => 'danger',
            self::Expired, self::Replaced => 'gray',
        };
    }
}
