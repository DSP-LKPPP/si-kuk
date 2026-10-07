<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Pages;

use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
use Filament\Resources\Pages\EditRecord;

class EditSurveyImportBatch extends EditRecord
{
    protected static string $resource = SurveyImportBatchResource::class;
}
