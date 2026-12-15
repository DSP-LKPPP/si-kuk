<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireRespondents\Pages;

use App\Filament\Resources\QuestionnaireRespondents\QuestionnaireRespondentResource;
use Carbon\Carbon;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListQuestionnaireRespondents extends ListRecords
{
    private const array RESPONDENT_TYPE_LABELS = [
        'peserta' => 'Peserta',
        'pengawas' => 'Pengawas',
        'penyelenggara' => 'Penyelenggara',
        'asesor' => 'Asesor',
        'tim_layanan' => 'Tim Layanan',
    ];

    protected static string $resource = QuestionnaireRespondentResource::class;

    public function getTabs(): array
    {
        $respondentCounts = QuestionnaireRespondentResource::getEloquentQuery()
            ->reorder()
            ->select('survey_submissions.respondent_type')
            ->selectRaw('COUNT(*) AS respondents_count')
            ->groupBy('survey_submissions.respondent_type')
            ->pluck('respondents_count', 'survey_submissions.respondent_type');

        return [
            'peserta' => Tab::make('Peserta')
                ->badge((int) ($respondentCounts['peserta'] ?? 0))
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('survey_submissions.respondent_type', 'peserta')),
            'pengawas' => Tab::make('Pengawas')
                ->badge((int) ($respondentCounts['pengawas'] ?? 0))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('survey_submissions.respondent_type', 'pengawas')),
            'penyelenggara' => Tab::make('Penyelenggara')
                ->badge((int) ($respondentCounts['pelaksana'] ?? 0))
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('survey_submissions.respondent_type', 'pelaksana')),
            'asesor' => Tab::make('Asesor')
                ->badge((int) ($respondentCounts['asesor'] ?? 0))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('survey_submissions.respondent_type', 'asesor')),
            'tim_layanan' => Tab::make('Tim Layanan')
                ->badge((int) ($respondentCounts['tim_layanan'] ?? 0))
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('survey_submissions.respondent_type', 'tim_layanan')),
        ];
    }

    public function getContextualTableHeading(): string
    {
        $respondentLabel = self::RESPONDENT_TYPE_LABELS[$this->activeTab] ?? 'Peserta';
        $heading = 'Pengisi Kuesioner · '.$respondentLabel;

        if ($this->hasActiveDateFilter()) {
            $heading .= ' · Hasil Filter';
        }

        if (filled($this->tableSearch)) {
            $heading .= ' · Hasil Pencarian';
        }

        return $heading;
    }

    public function getContextualTableDescription(): string
    {
        $contexts = [];
        $dateFilter = $this->getTableFilterState('latest_submission_date');
        $startDate = $dateFilter['from'] ?? null;
        $endDate = $dateFilter['until'] ?? null;

        if (filled($startDate) && filled($endDate)) {
            $contexts[] = 'Terakhir mengisi: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y')
                .' – '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        } elseif (filled($startDate)) {
            $contexts[] = 'Terakhir mengisi sejak '.Carbon::parse((string) $startDate)->translatedFormat('d M Y');
        } elseif (filled($endDate)) {
            $contexts[] = 'Terakhir mengisi hingga '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        }

        if (filled($this->tableSearch)) {
            $contexts[] = 'Pencarian: '.str((string) $this->tableSearch)->limit(60)->toString();
        }

        $description = 'Satu baris mewakili satu responden unik. Email ditampilkan di bawah nama, disertai jumlah sesi dan waktu pengisian terakhir.';

        return $contexts === []
            ? $description
            : $description.' Tampilan saat ini: '.implode(' · ', $contexts).'.';
    }

    private function hasActiveDateFilter(): bool
    {
        $dateFilter = $this->getTableFilterState('latest_submission_date');

        return filled($dateFilter['from'] ?? null) || filled($dateFilter['until'] ?? null);
    }
}
