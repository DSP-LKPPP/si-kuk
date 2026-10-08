<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Tables\Table;

class UserTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('email')->label('Email')->searchable()->sortable(),
            TextColumn::make('phone')->label('Telepon')->searchable(),
            TextColumn::make('roles.name')->label('Role')->badge(),
            TextColumn::make('account_status')->label('Status Akun')->badge()->formatStateUsing(fn (?string $state): string => match ($state) { 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan', default => ucfirst((string) $state), }),
            TextColumn::make('last_login_at')->label('Login Terakhir')->dateTime()->sortable(),
        ])->defaultSort('id','desc')->recordActions([EditAction::make()]);
    
    }
}
