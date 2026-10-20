<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Schemas;

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class AssessmentSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas program')
                ->description('Lengkapi identitas, cara pelaksanaan, dan jadwal program. Kode program akan dibuat otomatis dari nama.')
                ->schema([
                    Select::make('questionnaire_type_id')
                        ->label('Jenis Kuesioner')
                        ->options(fn (): array => QuestionnaireType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->preload()->native(false)->required(),
                    Select::make('questionnaire_level_id')
                        ->label('Level Kuesioner')
                        ->options(fn (): array => QuestionnaireLevel::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                        ->searchable()->preload()->native(false)->required(),
                    Select::make('delivery_mode')
                        ->label('Pelaksanaan')
                        ->options([
                            'ujian_daerah' => 'Ujian Daerah · Tatap Muka',
                            'online' => 'Online · Daring',
                        ])
                        ->native(false)
                        ->live()
                        ->default('ujian_daerah')
                        ->required()
                        ->helperText('Pilihan ini menentukan kebutuhan lokasi dan tim ujian.'),
                    TextInput::make('name')
                        ->label('Nama Program')
                        ->placeholder('Contoh: Uji Kompetensi PBJ Level 1 Kabupaten Boyolali')
                        ->required()
                        ->maxLength(255)
                        ->live(debounce: 250)
                        ->afterStateUpdated(fn (?string $state, Set $set, ?AssessmentSession $record) => $set(
                            'code',
                            AssessmentSession::uniqueCodeFromName($state ?? '', $record?->getKey()),
                        )),
                    TextInput::make('code')
                        ->label('Kode Program (Slug)')
                        ->placeholder('Terbentuk otomatis dari nama program')
                        ->readOnly()
                        ->required()
                        ->maxLength(80)
                        ->helperText('Dibuat otomatis dari nama program. Jika nama yang sama sudah digunakan, kode mendapat nomor pembeda.'),
                    Textarea::make('description')->label('Keterangan')->rows(3)->autosize()->maxLength(5000),
                    TextInput::make('location')
                        ->label('Lokasi Ujian')
                        ->placeholder('Contoh: Aula Kantor LKPP, Jakarta')
                        ->maxLength(255)
                        ->visible(fn (Get $get): bool => $get('delivery_mode') === 'ujian_daerah')
                        ->required(fn (Get $get): bool => $get('delivery_mode') === 'ujian_daerah'),
                ])->columns(2),

            Section::make('Jadwal & status')
                ->description('Gunakan status sebagai alur kerja: Draft → Terjadwal → Dibuka → Ditutup.')
                ->schema([
                    Select::make('status')->label('Status Program')->options([
                        'draft' => 'Draft',
                        'scheduled' => 'Terjadwal',
                        'open' => 'Dibuka',
                        'closed' => 'Ditutup',
                        'cancelled' => 'Dibatalkan',
                    ])->native(false)->default('draft')->required(),
                    DateTimePicker::make('starts_at')->label('Mulai pengisian')->seconds(false)->required(),
                    DateTimePicker::make('ends_at')->label('Batas pengisian')->seconds(false)->required()->after('starts_at'),
                ])->columns(2),

            Section::make(fn (Get $get): string => $get('delivery_mode') === 'online'
                ? 'Tim Ujian · Online'
                : 'Tim Ujian · Ujian Daerah')
                ->description(fn (Get $get): string => $get('delivery_mode') === 'online'
                    ? 'Pelaksanaan online tidak memerlukan tim lapangan. Peserta mengisi kuesioner secara daring.'
                    : 'Pilih penyelenggara dan pengawas yang bertugas di lokasi. Anda dapat menetapkan lebih dari satu orang untuk setiap peran.')
                ->schema(fn (Get $get): array => $get('delivery_mode') === 'online'
                    ? [
                        Placeholder::make('online_team_information')
                            ->label('Kebutuhan tim')
                            ->content('Tidak perlu menetapkan penyelenggara atau pengawas lapangan untuk program online.'),
                    ]
                    : [
                        Select::make('pelaksana_ids')
                            ->label('Penyelenggara Uji Kompetensi')
                            ->options(fn (): array => User::role('pelaksana')->where('account_status', 'approved')->orderBy('name')->pluck('name', 'id')->all())
                            ->multiple()->searchable()->preload()->native(false)
                            ->helperText('Pilih akun penyelenggara yang akan mengelola pelaksanaan di lokasi.'),
                        Select::make('pengawas_ids')
                            ->label('Pengawas Ujian')
                            ->options(fn (): array => User::role('pengawas')->where('account_status', 'approved')->orderBy('name')->pluck('name', 'id')->all())
                            ->multiple()->searchable()->preload()->native(false)
                            ->helperText('Pilih akun pengawas yang akan bertugas di lokasi.'),
                    ])
                ->columns(2),

        ]);
    }
}
