<?php

declare(strict_types=1);

namespace App\Filament\Pages\Monitoring;

use App\Integrations\Monitoring\Services\ApplicationHealthMetrics;
use App\Models\User;
use Filament\Pages\Page;

class ApplicationHealthPage extends Page
{
    protected string $view = 'filament.pages.monitoring.application-health';

    protected static ?string $title = 'Kesehatan Aplikasi';

    protected static ?string $navigationLabel = 'Kesehatan Aplikasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Monitoring';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static ?int $navigationSort = 2;

    protected ?string $subheading = 'Status aplikasi dan koneksi database diperbarui otomatis. CPU, disk host, dan penggunaan cloud memerlukan integrasi khusus sesuai platform.';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasAnyRole(['admin', 'super_admin']);
    }

    protected function getViewData(): array
    {
        return [
            'snapshot' => resolve(ApplicationHealthMetrics::class)->snapshot(),
        ];
    }
}
