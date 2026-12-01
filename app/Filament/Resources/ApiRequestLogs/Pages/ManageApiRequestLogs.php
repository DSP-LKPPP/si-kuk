<?php

declare(strict_types=1);

namespace App\Filament\Resources\ApiRequestLogs\Pages;

use App\Filament\Resources\ApiRequestLogs\ApiRequestLogResource;
use App\Filament\Resources\ApiRequestLogs\Widgets\ApiRequestStatsOverview;
use App\Filament\Resources\ApiRequestLogs\Widgets\ApiRequestVolumeChart;
use Filament\Resources\Pages\ManageRecords;

class ManageApiRequestLogs extends ManageRecords
{
    protected static string $resource = ApiRequestLogResource::class;

    protected static ?string $title = 'Monitoring API';

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ApiRequestStatsOverview::class,
            ApiRequestVolumeChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
