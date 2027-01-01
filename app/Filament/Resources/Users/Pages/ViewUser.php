<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\LoginCodes\Actions\IssueLoginCodeAction;
use App\Filament\Resources\Users\Actions\SyncFromMetabaseAction;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    public function getSubheading(): string
    {
        return $this->record->isManagedByMetabase()
            ? 'Data diri mengikuti Metabase. Gunakan Sync untuk mengambil data terbaru.'
            : 'Akun lokal, belum terhubung ke Metabase.';
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Data diri';
    }

    public function getContentTabIcon(): string
    {
        return 'heroicon-o-user';
    }

    protected function getHeaderActions(): array
    {
        return [
            SyncFromMetabaseAction::make(),
            IssueLoginCodeAction::forUser()->color('gray'),
            EditAction::make()
                ->label(fn (User $record): string => $record->isManagedByMetabase() ? 'Atur akses' : 'Ubah akun')
                ->icon('heroicon-o-key')
                ->color('gray'),
        ];
    }
}
