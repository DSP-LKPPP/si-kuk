<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsSurveyReport;
use Filament\Pages\Page;

class ParticipantSurveyReport extends Page
{
    use BuildsSurveyReport;

    protected string $view = 'filament.pages.survey-report-dashboard';

    protected static ?string $title = 'Hasil Kuesioner Peserta';

    protected static ?string $navigationLabel = 'Peserta';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 1;

    protected function audience(): string
    {
        return 'peserta';
    }
}
