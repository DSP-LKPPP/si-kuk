<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsSurveyReport;
use App\Support\RespondentType;
use Filament\Pages\Page;

class AssessorSurveyReport extends Page
{
    use BuildsSurveyReport;

    protected string $view = 'filament.pages.survey-report-dashboard';

    protected static ?string $title = 'Hasil Kuesioner Asesor';

    protected static ?string $navigationLabel = 'Asesor';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?int $navigationSort = 4;

    protected function audience(): string
    {
        return RespondentType::ASESOR;
    }
}
