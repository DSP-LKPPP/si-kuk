<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Services\AccountLinkingService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UserTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['submissions']))
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->weight('bold'),
                TextColumn::make('email')->label('Email')->searchable()->sortable(),
                TextColumn::make('identity_number')->label('NIK / NIP')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('institution')->label('Instansi / Pelaksana')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('roles.name')->label('Role')->badge(),
                TextColumn::make('submissions_count')
                    ->label('Kuesioner Terkait')
                    ->badge()
                    ->color(fn ($state): string => (int) $state > 0 ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('account_status')->label('Status Akun')->badge()->formatStateUsing(fn (?string $state): string => match ($state) {
                    'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan', default => ucfirst((string) $state),
                }),
                TextColumn::make('last_login_at')->label('Login Terakhir')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('sync_legacy')
                    ->label('Kaitkan Data Lama')
                    ->icon('heroicon-o-link')
                    ->color('info')
                    ->action(function (User $record): void {
                        $stats = AccountLinkingService::linkUserToLegacyData($record, Auth::id());

                        Notification::make()
                            ->title('Sinkronisasi data lama selesai')
                            ->body("{$stats['linked_submissions']} kuesioner baru dikaitkan & {$stats['linked_sessions']} penugasan program dihubungkan.")
                            ->success()
                            ->send();
                    }),
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui akun pengguna?')
                    ->modalDescription('Akun akan aktif dan otomatis disinkronkan dengan riwayat kuesioner lama.')
                    ->visible(fn (User $record): bool => $record->account_status === 'pending')
                    ->action(function (User $record): void {
                        $record->forceFill([
                            'account_status' => 'approved',
                            'approved_at' => now(),
                            'approved_by' => Auth::id(),
                        ])->save();

                        AccountLinkingService::linkUserToLegacyData($record, Auth::id());
                    }),
                EditAction::make(),
            ]);
    }
}
