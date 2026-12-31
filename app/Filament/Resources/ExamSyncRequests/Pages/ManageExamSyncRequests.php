<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExamSyncRequests\Pages;

use App\Filament\Resources\ExamSyncRequests\ExamSyncRequestResource;
use App\Integrations\Metabase\Services\MetabaseSchedulePullService;
use Filament\Resources\Pages\ManageRecords;

class ManageExamSyncRequests extends ManageRecords
{
    protected static string $resource = ExamSyncRequestResource::class;

    public function getSubheading(): string
    {
        return 'Orang yang mengisi kuesioner sebelum data ujiannya masuk. '.resolve(MetabaseSchedulePullService::class)->connectionSummary();
    }
}
