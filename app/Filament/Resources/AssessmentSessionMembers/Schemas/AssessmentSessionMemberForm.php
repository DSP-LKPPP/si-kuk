<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessionMembers\Schemas;

use App\Models\AssessmentSessionMember;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class AssessmentSessionMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('assessment_session_id')
                ->label('Pelaksanaan Ujian')
                ->disabled(self::isLockedByMetabase(...))
                ->relationship('assessmentSession', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('user_id')
                ->label('Akun Peserta (Opsional)')
                ->relationship('user', 'name')
                ->searchable()
                ->preload()
                ->nullable()
                ->unique(
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                        ->where('assessment_session_id', $get('assessment_session_id'))
                        ->where('role', 'peserta'),
                )
                ->helperText('Kosongkan jika peserta belum memiliki akun.'),
            TextInput::make('full_name')
                ->label('Nama Lengkap')
                ->disabled(self::isLockedByMetabase(...))
                ->required()
                ->maxLength(255),
            TextInput::make('identity_number')
                ->label('NIK / NIP')
                ->disabled(self::isLockedByMetabase(...))
                ->maxLength(60),
            TextInput::make('email')
                ->label('Email')
                ->disabled(self::isLockedByMetabase(...))
                ->email()
                ->maxLength(255),
            TextInput::make('attendance_status')
                ->label('Status Kehadiran')
                ->maxLength(30)
                ->placeholder('Contoh: terdaftar, hadir, tidak hadir'),
        ]);
    }

    private static function isLockedByMetabase(?AssessmentSessionMember $record): bool
    {
        return $record?->isManagedByMetabase() ?? false;
    }
}
