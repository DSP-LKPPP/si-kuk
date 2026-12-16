<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsSurveyReport;
use App\Support\LevelOneClusterCatalog;
use App\Support\RespondentType;
use Filament\Pages\Page;

/**
 * Laporan Google Form Peserta Level 1.
 */
class ParticipantSurveyReport extends Page
{
    use BuildsSurveyReport;

    protected string $view = 'filament.pages.survey-report-dashboard';

    protected static ?string $title = 'Hasil Kuesioner Peserta · Level 1';

    protected static ?string $navigationLabel = 'Peserta';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Level 1';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    protected function audience(): string
    {
        return RespondentType::PESERTA;
    }

    protected static function reportLevelCode(): string
    {
        return LevelOneClusterCatalog::LEVEL_CODE;
    }
}
