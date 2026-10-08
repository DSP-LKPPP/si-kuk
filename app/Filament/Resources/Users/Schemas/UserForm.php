<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(255),
            TextInput::make('email')->label('Email')->email()->required()->maxLength(255),
            TextInput::make('phone')->label('Telepon')->maxLength(30),
            Select::make('roles')
                ->label('Role / Peran')
                ->relationship(name: 'roles', titleAttribute: 'name')
                ->multiple()
                ->preload()
                ->searchable(),
            Select::make('account_status')->label('Status akun')->options(['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan'])->native(false)->default('approved')->required(),
            TextInput::make('password')->label('Password')->password()->revealable()->dehydrated(fn ($state) => filled($state))->required(fn (string $operation): bool => $operation === 'create'),
        ]);
    
    }
}
