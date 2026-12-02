<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

final class IdentityNumberDisplay
{
    public static function canViewFullValue(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    public static function forCurrentUser(?string $identityNumber): ?string
    {
        if ($identityNumber === null || trim($identityNumber) === '') {
            return null;
        }

        $identityNumber = trim($identityNumber);

        if (self::canViewFullValue()) {
            return $identityNumber;
        }

        $length = mb_strlen($identityNumber);

        if ($length <= 4) {
            return str_repeat('*', 4);
        }

        return str_repeat('*', $length - 4).mb_substr($identityNumber, -4);
    }
}
