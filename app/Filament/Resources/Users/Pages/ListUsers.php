<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Carbon\Carbon;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    public function getContextualTableHeading(): string
    {
        $heading = 'Pengguna';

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
        $accountStatus = $this->getTableFilterState('account_status')['value'] ?? null;

        if (filled($accountStatus)) {
            $contexts[] = 'Status akun: '.self::accountStatusLabel((string) $accountStatus);
        }

        $roleId = $this->getTableFilterState('role')['value'] ?? null;

        if (filled($roleId)) {
            $roleName = Role::query()->whereKey($roleId)->value('name');
            $contexts[] = 'Peran: '.(filled($roleName) ? self::roleLabel((string) $roleName) : 'Pilihan tersimpan');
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

        $description = 'Kelola akun, peran akses, dan status verifikasi. NIK/NIP hanya dapat dilihat penuh oleh super admin.';

        return $contexts === []
            ? $description
            : $description.' Tampilan saat ini: '.implode(' · ', $contexts).'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah pengguna'),
        ];
    }

    private function hasActiveTableFilters(): bool
    {
        return filled($this->getTableFilterState('account_status')['value'] ?? null)
            || filled($this->getTableFilterState('role')['value'] ?? null)
            || filled($this->getTableFilterState('created_at')['from'] ?? null)
            || filled($this->getTableFilterState('created_at')['until'] ?? null);
    }

    public static function accountStatusLabel(?string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'suspended' => 'Ditangguhkan',
            default => ucfirst((string) $status),
        };
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'pelaksana' => 'Penyelenggara',
            'pimpinan' => 'Stakeholder',
            default => Str::headline($role),
        };
    }
}
