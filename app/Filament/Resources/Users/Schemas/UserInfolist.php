<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Participant\Gender;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Support\IdentityNumberDisplay;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    Grid::make(1)
                        ->columnSpan(['default' => 1, 'lg' => 2])
                        ->schema([
                            self::personalSection(),
                            self::identitySection(),
                            self::employmentSection(),
                        ]),
                    Grid::make(1)
                        ->columnSpan(1)
                        ->schema([
                            self::sourceSection(),
                            self::accountSection(),
                        ]),
                ]),
        ]);
    }

    private static function personalSection(): Section
    {
        return Section::make('Data diri')
            ->icon('heroicon-o-user')
            ->columns(['default' => 1, 'sm' => 2])
            ->schema([
                TextEntry::make('name')->label('Nama lengkap')->weight('bold')->columnSpanFull(),
                TextEntry::make('participantProfile.gender')
                    ->label('Jenis kelamin')
                    ->formatStateUsing(fn (int $state): string => Gender::tryFrom($state)?->label() ?? (string) $state)
                    ->placeholder('—'),
                TextEntry::make('birth_date')
                    ->label('Tanggal lahir')
                    ->formatStateUsing(fn (User $record): string => $record->birth_date->translatedFormat('d F Y')." ({$record->birth_date->age} tahun)")
                    ->placeholder('—'),
                TextEntry::make('email')->label('Email')->icon('heroicon-o-envelope')->copyable()->placeholder('—'),
                TextEntry::make('phone')->label('Nomor telepon')->icon('heroicon-o-phone')->copyable()->placeholder('—'),
            ]);
    }

    private static function identitySection(): Section
    {
        return Section::make('Nomor identitas')
            ->icon('heroicon-o-identification')
            ->description(IdentityNumberDisplay::canViewFullValue() ? null : 'Hanya super admin yang dapat melihat nomor lengkap.')
            ->columns(['default' => 1, 'sm' => 2])
            ->schema([
                self::maskedEntry('participantProfile.nip', 'NIP'),
                self::maskedEntry('participantProfile.nik', 'NIK'),
                self::maskedEntry('participantProfile.nrp', 'NRP'),
                TextEntry::make('participantProfile.exam_number')->label('Nomor ujian')->copyable()->placeholder('—'),
                self::maskedEntry('identity_number', 'NIK / NIP akun')
                    ->helperText('Dipakai untuk mencocokkan riwayat kuesioner.'),
            ]);
    }

    private static function employmentSection(): Section
    {
        return Section::make('Pendidikan dan pekerjaan')
            ->icon('heroicon-o-briefcase')
            ->columns(['default' => 1, 'sm' => 2])
            ->schema([
                TextEntry::make('participantProfile.last_education')->label('Pendidikan terakhir')->placeholder('—'),
                TextEntry::make('participantProfile.employment')->label('Pekerjaan')->placeholder('—'),
                TextEntry::make('institution')->label('Instansi')->placeholder('—')->columnSpanFull(),
            ]);
    }

    private static function sourceSection(): Section
    {
        return Section::make('Sumber data')
            ->icon('heroicon-o-circle-stack')
            ->schema([
                TextEntry::make('data_source')
                    ->label('Sumber')
                    ->state(fn (User $record): string => $record->isManagedByMetabase() ? 'Metabase' : 'Lokal')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Metabase' ? 'info' : 'gray'),
                TextEntry::make('metabaseMapping.external_id')
                    ->label('ID Metabase')
                    ->copyable()
                    ->visible(fn (User $record): bool => $record->isManagedByMetabase()),
                TextEntry::make('metabaseMapping.last_synced_at')
                    ->label('Sync terakhir')
                    ->dateTime('d M Y, H:i')
                    ->visible(fn (User $record): bool => $record->isManagedByMetabase()),
            ]);
    }

    private static function accountSection(): Section
    {
        return Section::make('Akun aplikasi')
            ->icon('heroicon-o-shield-check')
            ->schema([
                TextEntry::make('account_status')
                    ->label('Status akun')
                    ->formatStateUsing(fn (?string $state): string => ListUsers::accountStatusLabel($state))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected', 'suspended' => 'danger',
                        default => 'gray',
                    }),
                TextEntry::make('role_labels')
                    ->label('Peran')
                    ->state(fn (User $record): array => $record->roles
                        ->map(fn (Role $role): string => ListUsers::roleLabel($role->name))
                        ->all())
                    ->badge()
                    ->placeholder('Belum ada peran'),
                TextEntry::make('submissions_total')
                    ->label('Kuesioner terkait')
                    ->state(fn (User $record): int => $record->submissions()->count()),
                TextEntry::make('last_login_at')->label('Login terakhir')->dateTime('d M Y, H:i')->placeholder('Belum pernah'),
                TextEntry::make('created_at')->label('Akun dibuat')->dateTime('d M Y, H:i')->placeholder('—'),
            ]);
    }

    private static function maskedEntry(string $name, string $label): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->formatStateUsing(fn (?string $state): ?string => IdentityNumberDisplay::forCurrentUser($state))
            ->placeholder('—');
    }
}
