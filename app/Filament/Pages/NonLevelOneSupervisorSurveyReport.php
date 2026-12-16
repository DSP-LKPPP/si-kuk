<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsSurveyReport;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Filament\Pages\Page;

/**
 * Laporan Google Form Pengawas Non Level 1.
 */
class NonLevelOneSupervisorSurveyReport extends Page
{
    use BuildsSurveyReport;

    protected string $view = 'filament.pages.survey-report-dashboard';

    protected static ?string $title = 'Hasil Kuesioner Pengawas · Non Level 1';

    protected static ?string $navigationLabel = 'Pengawas';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Non Level 1';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-eye';

    protected static ?int $navigationSort = 3;

    protected function audience(): string
    {
        return RespondentType::PENGAWAS;
    }

    protected static function reportLevelCode(): string
    {
        return NonLevelOneClusterCatalog::LEVEL_CODE;
    }
}
