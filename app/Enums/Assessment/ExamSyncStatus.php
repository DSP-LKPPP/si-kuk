<?php

declare(strict_types=1);

namespace App\Enums\Assessment;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ExamSyncStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case NeedsReview = 'needs_review';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu data PPSDM',
            self::NeedsReview => 'Diperiksa pengelola',
            self::Completed => 'Sudah terhubung',
            self::Rejected => 'Ditolak',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::NeedsReview => 'info',
            self::Completed => 'success',
            self::Rejected => 'gray',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::NeedsReview;
    }
}
