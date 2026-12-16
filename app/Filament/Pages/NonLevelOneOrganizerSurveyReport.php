<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsSurveyReport;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Filament\Pages\Page;

/**
 * Laporan Google Form Penyelenggara (PUK) Non Level 1.
 */
class NonLevelOneOrganizerSurveyReport extends Page
{
    use BuildsSurveyReport;

    protected string $view = 'filament.pages.survey-report-dashboard';

    protected static ?string $title = 'Hasil Kuesioner Penyelenggara (PUK) · Non Level 1';

    protected static ?string $navigationLabel = 'PUK / Penyelenggara';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Non Level 1';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static ?int $navigationSort = 4;

    protected function audience(): string
    {
        return RespondentType::PELAKSANA;
    }

    protected static function reportLevelCode(): string
    {
        return NonLevelOneClusterCatalog::LEVEL_CODE;
    }
}
