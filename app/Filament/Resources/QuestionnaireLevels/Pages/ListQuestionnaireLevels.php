<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireLevels\Pages;

use App\Filament\Resources\QuestionnaireLevels\QuestionnaireLevelResource;
use Carbon\Carbon;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestionnaireLevels extends ListRecords
{
    protected static string $resource = QuestionnaireLevelResource::class;

    public function getContextualTableHeading(): string
    {
        $heading = 'Level Kuesioner';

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
        $isActive = $this->getTableFilterState('is_active')['value'] ?? null;

        if (in_array($isActive, [true, 1, '1'], true)) {
            $contexts[] = 'Status: Aktif';
        } elseif (in_array($isActive, [false, 0, '0'], true)) {
            $contexts[] = 'Status: Nonaktif';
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

        $description = 'Kelola urutan level dan ketersediaannya pada Program Ujian.';

        return $contexts === []
            ? $description
            : $description.' Tampilan saat ini: '.implode(' · ', $contexts).'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Level Kuesioner'),
        ];
    }

    private function hasActiveTableFilters(): bool
    {
        return filled($this->getTableFilterState('is_active')['value'] ?? null)
            || filled($this->getTableFilterState('created_at')['from'] ?? null)
            || filled($this->getTableFilterState('created_at')['until'] ?? null);
    }
}
