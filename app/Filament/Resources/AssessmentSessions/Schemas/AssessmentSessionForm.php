<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Schemas;

use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AssessmentSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas program')
                ->description('Satu program adalah satu kegiatan nyata. Tim Kuesioner membuatnya terlebih dahulu, lalu menetapkan jadwal, lokasi, dan tim pelaksana.')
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
                            'ujian_daerah' => 'Ujian Daerah (Onsite)',
                            'online' => 'Online',
                        ])->native(false)->live()->required()
                        ->helperText('Ujian Daerah membutuhkan Pelaksana dan Pengawas. Online hanya membutuhkan Peserta.'),
                    TextInput::make('name')->label('Nama Program')->placeholder('Contoh: Ujian Daerah PBJ Level 1 — Boyolali')->required()->maxLength(255),
                    TextInput::make('code')->label('Kode Program')->placeholder('Contoh: UD-PBJ-L1-BOY-001')->required()->maxLength(80),
                    Textarea::make('description')->label('Keterangan')->rows(3)->autosize()->maxLength(5000),
                    TextInput::make('location')->label('Lokasi')->placeholder('Contoh: Kabupaten Boyolali')->maxLength(255),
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

            Section::make('Tim Ujian')
                ->description('Untuk Ujian Daerah, satu program dapat memiliki beberapa Penyelenggara dan beberapa Pengawas. Semua harus memiliki akun yang sudah disetujui admin.')
                ->schema([
                    Select::make('pelaksana_ids')
                        ->label('Penyelenggara Uji Kompetensi')
                        ->options(fn (): array => User::role('pelaksana')->where('account_status', 'approved')->orderBy('name')->pluck('name', 'id')->all())
                        ->multiple()->searchable()->preload()->native(false)
                        ->visible(fn (Get $get): bool => $get('delivery_mode') === 'ujian_daerah'),
                    Select::make('pengawas_ids')
                        ->label('Pengawas Ujian')
                        ->options(fn (): array => User::role('pengawas')->where('account_status', 'approved')->orderBy('name')->pluck('name', 'id')->all())
                        ->multiple()->searchable()->preload()->native(false)
                        ->visible(fn (Get $get): bool => $get('delivery_mode') === 'ujian_daerah'),
                ])->columns(2),

        ]);
    }
}
