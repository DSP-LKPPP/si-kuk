<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class UserTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('email')->label('Email')->searchable()->sortable(),
            TextColumn::make('phone')->label('Telepon')->searchable(),
            TextColumn::make('roles.name')->label('Role')->badge(),
            TextColumn::make('account_status')->label('Status Akun')->badge()->formatStateUsing(fn (?string $state): string => match ($state) {
                'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan', default => ucfirst((string) $state),
            }),
            TextColumn::make('last_login_at')->label('Login Terakhir')->dateTime()->sortable(),
        ])->defaultSort('id', 'desc')->recordActions([
            Action::make('approve')
                ->label('Setujui')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Setujui akun pengguna?')
                ->modalDescription('Akun akan aktif dan dapat menggunakan fitur sesuai peran serta penugasan yang diberikan.')
                ->visible(fn (User $record): bool => $record->account_status === 'pending')
                ->action(function (User $record): void {
                    $record->forceFill([
                        'account_status' => 'approved',
                        'approved_at' => now(),
                        'approved_by' => Auth::id(),
                    ])->save();
                }),
            EditAction::make(),
        ]);

    }
}
