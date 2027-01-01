<?php

declare(strict_types=1);

namespace App\Enums\Security;

enum LoginCodeRequestStatus: string
{
    case Pending = 'pending';
    case Fulfilled = 'fulfilled';
    case Rejected = 'rejected';
}
