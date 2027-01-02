<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Enums\Security\RoleName;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ListUsers extends ListRecords
{
    private const string ROLE_TAB_PREFIX = 'peran-';

    private const string NO_ROLE_TAB = 'tanpa-peran';

    /** Urutan tab: responden kuesioner lebih dulu, lalu pengelola aplikasi. */
    private const array ROLE_TAB_ORDER = [
        RoleName::Peserta->value,
        RoleName::Pelaksana->value,
        RoleName::Pengawas->value,
        RoleName::Asesor->value,
        RoleName::TimLayanan->value,
        RoleName::Pimpinan->value,
        RoleName::Pengelola->value,
        RoleName::Admin->value,
        RoleName::SuperAdmin->value,
    ];

    protected static string $resource = UserResource::class;

    /**
     * @var array<string, array<string, int>>
     */
    private array $filteredTabCountsCache = [];

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Semua')
                ->badge(fn (): string => self::formatCount($this->getFilteredTabCounts()['all'] ?? 0)),
        ];

        $roleNames = Role::query()->orderBy('name')->pluck('name')
            ->sortBy(static fn (string $name): int => ($position = array_search($name, self::ROLE_TAB_ORDER, true)) === false ? count(self::ROLE_TAB_ORDER) : $position);

        foreach ($roleNames as $roleName) {
            $tabKey = self::ROLE_TAB_PREFIX.$roleName;

            $tabs[$tabKey] = Tab::make(self::roleLabel($roleName))
                ->badge(fn (): string => self::formatCount($this->getFilteredTabCounts()[$tabKey] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRelation('roles', 'name', $roleName));
        }

        if (UserResource::getEloquentQuery()->whereDoesntHave('roles')->exists()) {
            $tabs[self::NO_ROLE_TAB] = Tab::make('Belum ada peran')
                ->badge(fn (): string => self::formatCount($this->getFilteredTabCounts()[self::NO_ROLE_TAB] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereDoesntHave('roles'));
        }

        return $tabs;
    }

    public function getContextualTableHeading(): string
    {
        $heading = 'Pengguna';

        if (($tabLabel = $this->getActiveRoleTabLabel()) !== null) {
            $heading .= ' · '.$tabLabel;
        }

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

    private function getActiveRoleTabLabel(): ?string
    {
        if (blank($this->activeTab) || $this->activeTab === 'all') {
            return null;
        }

        $label = ($this->getCachedTabs()[$this->activeTab] ?? null)?->getLabel();

        return is_string($label) ? $label : null;
    }

    /**
     * Jumlah akun per tab sesuai filter dan pencarian. Akun dengan beberapa peran dihitung di setiap perannya.
     *
     * @return array<string, int>
     */
    private function getFilteredTabCounts(): array
    {
        $cacheKey = serialize([
            $this->tableFilters ?? [],
            $this->getTableSearch(),
            $this->getTableColumnSearches(),
        ]);

        if (array_key_exists($cacheKey, $this->filteredTabCountsCache)) {
            return $this->filteredTabCountsCache[$cacheKey];
        }

        $activeTab = $this->activeTab;
        $this->activeTab = 'all';

        try {
            $query = $this->getFilteredTableQuery();
        } finally {
            $this->activeTab = $activeTab;
        }

        if ($query === null) {
            return $this->filteredTabCountsCache[$cacheKey] = ['all' => 0];
        }

        $query->reorder()->select('users.id');
        $tabCounts = [
            'all' => $query->clone()->count(),
            self::NO_ROLE_TAB => $query->clone()->whereDoesntHave('roles')->count(),
        ];
        $roleCounts = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->whereIn('model_has_roles.model_id', $query->clone()->toBase())
            ->groupBy('roles.name')
            ->selectRaw('roles.name, COUNT(*) as users_count')
            ->pluck('users_count', 'name');

        foreach ($roleCounts as $roleName => $count) {
            $tabCounts[self::ROLE_TAB_PREFIX.$roleName] = (int) $count;
        }

        return $this->filteredTabCountsCache[$cacheKey] = $tabCounts;
    }

    private static function formatCount(int $count): string
    {
        return number_format($count, 0, ',', '.');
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
