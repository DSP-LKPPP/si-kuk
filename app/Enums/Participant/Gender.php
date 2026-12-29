<?php

declare(strict_types=1);

namespace App\Enums\Participant;

/** Kode mengikuti kolom users.gender di sistem PPSDM. */
enum Gender: int
{
    case Male = 1;
    case Female = 2;

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Laki-laki',
            self::Female => 'Perempuan',
        };
    }
}
