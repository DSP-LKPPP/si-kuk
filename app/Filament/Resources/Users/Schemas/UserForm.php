<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Support\IdentityNumberDisplay;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data diri')
                ->description('Untuk akun internal yang tidak berasal dari Metabase.')
                ->hidden(fn (?User $record): bool => $record?->isManagedByMetabase() ?? false)
                ->columns(2)
                ->columnSpanFull()
                ->schema(self::identityFields()),
            Section::make('Akses akun')
                ->description(fn (?User $record): ?string => $record?->isManagedByMetabase()
                    ? 'Data diri mengikuti Metabase dan diperbarui lewat Sync. Di sini Anda hanya mengatur aksesnya.'
                    : null)
                ->columns(2)
                ->columnSpanFull()
                ->schema(self::accessFields()),
        ]);
    }

    /**
     * @return list<TextInput>
     */
    private static function identityFields(): array
    {
        return [
            TextInput::make('name')->label('Nama Lengkap / Nama Pengawas / Pelaksana')->required()->maxLength(255),
            TextInput::make('email')->label('Email')->email()->required()->maxLength(255),
            ...(IdentityNumberDisplay::canViewFullValue() ? [
                TextInput::make('identity_number')
                    ->label('NIK / NIP (Opsional)')
                    ->maxLength(50)
                    ->helperText('Digunakan untuk mencocokkan otomatis riwayat kuesioner Peserta Daerah (Onsite).'),
            ] : []),
            TextInput::make('institution')
                ->label('Instansi / Pelaksana Uji Kompetensi (Opsional)')
                ->maxLength(255)
                ->helperText('Digunakan untuk mencocokkan otomatis akun Penyelenggara dengan Pelaksana Uji Kompetensi.'),
            TextInput::make('phone')->label('Telepon')->maxLength(30),
        ];
    }

    /**
     * @return list<Select|TextInput>
     */
    private static function accessFields(): array
    {
        return [
            Select::make('roles')
                ->label('Role / Peran')
                ->relationship(name: 'roles', titleAttribute: 'name')
                ->getOptionLabelFromRecordUsing(fn (Role $record): string => match ($record->name) {
                    'pelaksana' => 'Penyelenggara',
                    'pimpinan' => 'Stakeholder',
                    default => str($record->name)->replace('_', ' ')->title()->toString(),
                })
                ->multiple()
                ->preload()
                ->searchable(),
            Select::make('account_status')->label('Status akun')->options(['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan'])->native(false)->default('approved')->required(),
            TextInput::make('password')->label('Password')->password()->revealable()->dehydrated(fn ($state) => filled($state))->required(fn (string $operation): bool => $operation === 'create'),
        ];
    }
}
