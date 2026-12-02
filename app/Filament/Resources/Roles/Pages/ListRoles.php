<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Carbon\Carbon;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Str;

class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    public function getContextualTableHeading(): string
    {
        $heading = 'Peran & Izin';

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
        $guard = $this->getTableFilterState('guard_name')['value'] ?? null;

        if (filled($guard)) {
            $contexts[] = 'Guard: '.Str::headline((string) $guard);
        }

        $permissionState = $this->getTableFilterState('permission_state')['value'] ?? null;

        if ($permissionState === 'has_permissions') {
            $contexts[] = 'Izin: Memiliki izin terhubung';
        } elseif ($permissionState === 'without_permissions') {
            $contexts[] = 'Izin: Belum ada izin terhubung';
        }

        $dateFilter = $this->getTableFilterState('updated_at') ?? [];
        $startDate = $dateFilter['from'] ?? null;
        $endDate = $dateFilter['until'] ?? null;

        if (filled($startDate) && filled($endDate)) {
            $contexts[] = 'Tanggal perubahan: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y')
                .' – '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        } elseif (filled($startDate)) {
            $contexts[] = 'Tanggal perubahan sejak '.Carbon::parse((string) $startDate)->translatedFormat('d M Y').' – hari ini';
        } elseif (filled($endDate)) {
            $contexts[] = 'Tanggal perubahan hingga '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        }

        if (filled($this->tableSearch)) {
            $contexts[] = 'Pencarian: '.str((string) $this->tableSearch)->limit(60)->toString();
        }

        $description = 'Kelola peran dan izin akses. Kolom tanggal tambahan dapat ditampilkan melalui Pilih kolom.';

        return $contexts === []
            ? $description
            : $description.' Tampilan saat ini: '.implode(' · ', $contexts).'.';
    }

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Buat peran'),
        ];
    }

    private function hasActiveTableFilters(): bool
    {
        return filled($this->getTableFilterState('guard_name')['value'] ?? null)
            || filled($this->getTableFilterState('permission_state')['value'] ?? null)
            || filled($this->getTableFilterState('updated_at')['from'] ?? null)
            || filled($this->getTableFilterState('updated_at')['until'] ?? null);
    }
}
