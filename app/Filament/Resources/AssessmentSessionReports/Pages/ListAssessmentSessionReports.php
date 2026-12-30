<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessionReports\Pages;

use App\Filament\Resources\AssessmentSessionReports\AssessmentSessionReportResource;
use Filament\Resources\Pages\ListRecords;

class ListAssessmentSessionReports extends ListRecords
{
    protected static string $resource = AssessmentSessionReportResource::class;

    protected ?string $subheading = 'Data final setelah ujian dari Berita Acara di PPSDM. Data jadwal awalnya tetap ada di Data Pelaksana Ujian.';
}
