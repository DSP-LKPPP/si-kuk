<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentSession;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListSurveyForms extends ListRecords
{
    private const array AUDIENCE_LABELS = [
        'peserta' => 'Peserta',
        'pengawas' => 'Pengawas',
        'pelaksana' => 'Penyelenggara',
    ];

    protected static string $resource = SurveyFormResource::class;

    public function getContextualTableHeading(): string
    {
        $heading = 'Template Form';

        if ($this->hasActiveTableFilters()) {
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
        $audience = $this->getTableFilterState('audience')['value'] ?? null;

        if (filled($audience)) {
            $contexts[] = 'Pengisi: '.(self::AUDIENCE_LABELS[$audience] ?? (string) $audience);
        }

        $isActive = $this->getTableFilterState('is_active')['value'] ?? null;

        if (in_array($isActive, [true, 1, '1'], true)) {
            $contexts[] = 'Akses: Aktif';
        } elseif (in_array($isActive, [false, 0, '0'], true)) {
            $contexts[] = 'Akses: Nonaktif';
        }

        $assessmentSessionId = $this->getTableFilterState('assessment_session_id')['value'] ?? null;

        if (filled($assessmentSessionId)) {
            $programName = AssessmentSession::query()->whereKey($assessmentSessionId)->value('name');
            $contexts[] = 'Program: '.($programName ?: 'Pilihan tersimpan');
        }

        $dateFilter = $this->getTableFilterState('created_at') ?? [];
        $startDate = $dateFilter['from'] ?? null;
        $endDate = $dateFilter['until'] ?? null;

        if (filled($startDate) && filled($endDate)) {
            $contexts[] = 'Tanggal dibuat: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y')
                .' – '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        } elseif (filled($startDate)) {
            $contexts[] = 'Tanggal dibuat sejak '.Carbon::parse((string) $startDate)->translatedFormat('d M Y').' – hari ini';
        } elseif (filled($endDate)) {
            $contexts[] = 'Tanggal dibuat hingga '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        }

        if (filled($this->tableSearch)) {
            $contexts[] = 'Pencarian: '.str((string) $this->tableSearch)->limit(60)->toString();
        }

        $description = 'Kelola template kuesioner, sasaran pengisi, akses responden, dan status publikasi.';

        return $contexts === []
            ? $description
            : $description.' Tampilan saat ini: '.implode(' · ', $contexts).'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importTemplate')
                ->label('Import Template dari Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->url(SurveyFormResource::getUrl('import'))
                ->visible(fn (): bool => SurveyFormResource::canCreate()),
            Action::make('createTemplate')
                ->label('Buat Template Form')
                ->icon('heroicon-o-plus')
                ->url(url('/admin/survey-forms/create')),
        ];
    }

    private function hasActiveTableFilters(): bool
    {
        return filled($this->getTableFilterState('audience')['value'] ?? null)
            || filled($this->getTableFilterState('is_active')['value'] ?? null)
            || filled($this->getTableFilterState('assessment_session_id')['value'] ?? null)
            || filled($this->getTableFilterState('created_at')['from'] ?? null)
            || filled($this->getTableFilterState('created_at')['until'] ?? null);
    }
}
