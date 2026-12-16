<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsSurveyReport;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Filament\Pages\Page;

/**
 * Laporan Google Form Peserta Non Level 1.
 */
class NonLevelOneParticipantSurveyReport extends Page
{
    use BuildsSurveyReport;

    protected string $view = 'filament.pages.survey-report-dashboard';

    protected static ?string $title = 'Hasil Kuesioner Peserta · Non Level 1';

    protected static ?string $navigationLabel = 'Peserta';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Non Level 1';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    protected function audience(): string
    {
        return RespondentType::PESERTA;
    }

    protected static function reportLevelCode(): string
    {
        return NonLevelOneClusterCatalog::LEVEL_CODE;
    }
}
