<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsSurveyReport;
use App\Support\RespondentType;
use Filament\Pages\Page;

class ServiceTeamSurveyReport extends Page
{
    use BuildsSurveyReport;

    protected string $view = 'filament.pages.survey-report-dashboard';

    protected static ?string $title = 'Hasil Kuesioner Tim Layanan';

    protected static ?string $navigationLabel = 'Tim Layanan';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-lifebuoy';

    protected static ?int $navigationSort = 5;

    protected function audience(): string
    {
        return RespondentType::TIM_LAYANAN;
    }
}
