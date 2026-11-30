<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Schemas;

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class AssessmentSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns([
                'default' => 1,
                'xl' => 12,
            ])
            ->components([
                View::make('filament.resources.assessment-sessions.partials.calendar-event-header')
                    ->columnSpanFull(),

                Group::make([
                    Section::make(fn (Get $get): string => $get('delivery_mode') === 'online'
                        ? 'Detail Acara & Jadwal Kalender (Ujian Online)'
                        : 'Detail Acara & Jadwal Kalender (Ujian Daerah / Onsite)')
                        ->icon('heroicon-o-calendar-days')
                        ->description(fn (Get $get): string => $get('delivery_mode') === 'online'
                            ? 'Atur judul pelaksanaan daring, rentang waktu mulai–selesai pada kalender, serta kategori kuesioner Peserta.'
                            : 'Atur nama instansi Pelaksana Uji Kompetensi, jadwal mulai–selesai pada kalender, lokasi TUK, dan kategori kuesioner.')
                        ->schema([
                            TextInput::make('name')
                                ->label(fn (Get $get): string => $get('delivery_mode') === 'online'
                                    ? 'Judul Acara / Data Pelaksanaan Ujian'
                                    : 'Judul Acara / Pelaksana Uji Kompetensi')
                                ->placeholder(fn (Get $get): string => $get('delivery_mode') === 'online'
                                    ? 'Contoh: Ujian Khusus Satu Instansi'
                                    : 'Contoh: Balai Diklat Aparatur KKP / LPKN / DPD IAPI JATIM')
                                ->prefixIcon('heroicon-o-bookmark-square')
                                ->required()
                                ->maxLength(255)
                                ->live(debounce: 250)
                                ->afterStateUpdated(fn (?string $state, Set $set, ?AssessmentSession $record) => $set(
                                    'code',
                                    AssessmentSession::uniqueCodeFromName($state ?? '', $record?->getKey()),
                                ))
                                ->columnSpanFull(),

                            Select::make('delivery_mode')
                                ->label('Mode Pelaksanaan')
                                ->prefixIcon('heroicon-o-globe-alt')
                                ->options([
                                    'ujian_daerah' => 'Ujian Daerah · Onsite (Pelaksana Uji Kompetensi)',
                                    'online' => 'Online · Daring (Data Pelaksanaan Ujian)',
                                ])
                                ->native(false)
                                ->live()
                                ->default('ujian_daerah')
                                ->required()
                                ->helperText(fn (Get $get): string => $get('delivery_mode') === 'online'
                                    ? 'Hanya menampilkan tab Respon Peserta.'
                                    : 'Menampilkan tab Respon Peserta, Penyelenggara, dan Pengawas.'),

                            Select::make('status')
                                ->label('Status Warna Kalender')
                                ->prefixIcon('heroicon-o-swatch')
                                ->options([
                                    'open' => '🟢 Dibuka (Berlangsung)',
                                    'scheduled' => '🟡 Terjadwal (Mendatang)',
                                    'closed' => '⚪ Ditutup (Selesai)',
                                    'draft' => '⚪ Draft ( Persiapan)',
                                    'cancelled' => '🔴 Dibatalkan',
                                ])
                                ->native(false)
                                ->live()
                                ->default('open')
                                ->required()
                                ->helperText('Menentukan warna label acara pada Kalender Dasbor.'),

                            DatePicker::make('metadata.assessment_date')
                                ->label('Tanggal Pelaksanaan')
                                ->placeholder('Otomatis dari kolom Tanggal Pelaksanaan saat import / pilih tanggal')
                                ->prefixIcon('heroicon-o-calendar-days')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->format('Y-m-d')
                                ->live()
                                ->helperText('Diambil dari kolom "Tanggal Pelaksanaan" pada hasil import (bukan dari Timestamp).')
                                ->columnSpanFull(),

                            DateTimePicker::make('starts_at')
                                ->label('Waktu Mulai Pelaksanaan (Opsional / Nullable)')
                                ->placeholder('Kosongkan jika hanya memakai Tanggal Pelaksanaan')
                                ->prefixIcon('heroicon-o-calendar')
                                ->native(false)
                                ->displayFormat('d/m/Y H:i')
                                ->seconds(false)
                                ->nullable()
                                ->live()
                                ->helperText('Biarkan kosong (nullable) untuk data import yang tidak memiliki jam mulai.'),

                            DateTimePicker::make('ends_at')
                                ->label('Waktu Selesai Pelaksanaan (Opsional / Nullable)')
                                ->placeholder('Kosongkan jika hanya memakai Tanggal Pelaksanaan')
                                ->prefixIcon('heroicon-o-clock')
                                ->native(false)
                                ->displayFormat('d/m/Y H:i')
                                ->seconds(false)
                                ->nullable()
                                ->live()
                                ->after('starts_at')
                                ->helperText('Biarkan kosong (nullable) untuk data import yang tidak memiliki jam selesai.'),

                            TextInput::make('location')
                                ->label('Lokasi Pelaksanaan / TUK')
                                ->placeholder('Contoh: Universitas Negeri Malang / Hotel Sunlake Sunter')
                                ->prefixIcon('heroicon-o-map-pin')
                                ->maxLength(255)
                                ->live(debounce: 250)
                                ->visible(fn (Get $get): bool => $get('delivery_mode') === 'ujian_daerah')
                                ->helperText('Otomatis terisi dari lokasi TUK pada file import jika dikosongkan.')
                                ->columnSpanFull(),

                            Select::make('questionnaire_type_id')
                                ->label('Jenis Kuesioner')
                                ->prefixIcon('heroicon-o-clipboard-document')
                                ->options(fn (): array => QuestionnaireType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()->preload()->native(false)->required(),

                            Select::make('questionnaire_level_id')
                                ->label('Level Kuesioner')
                                ->prefixIcon('heroicon-o-academic-cap')
                                ->options(fn (): array => QuestionnaireLevel::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                                ->searchable()->preload()->native(false)->required(),

                            TextInput::make('code')
                                ->label('Kode Unik Acara (Slug)')
                                ->placeholder('Terbentuk otomatis')
                                ->prefixIcon('heroicon-o-hashtag')
                                ->readOnly()
                                ->required()
                                ->maxLength(80)
                                ->helperText('Digunakan untuk mencocokkan nama Pelaksana secara otomatis saat import.')
                                ->columnSpanFull(),
                        ])
                        ->columns(2),

                    Section::make('Kuota Peserta & Verifikasi Kehadiran')
                        ->icon('heroicon-o-user-group')
                        ->description('Pantau kuota peserta terdaftar, jumlah peserta hadir aktual menurut Pengawas, serta rasio pengisian kuesioner.')
                        ->schema([
                            TextInput::make('registered_participants')
                                ->label('Jumlah Peserta Terdaftar')
                                ->placeholder('Contoh: 50')
                                ->numeric()
                                ->minValue(0)
                                ->suffix('peserta')
                                ->live(debounce: 200)
                                ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                    $present = $get('present_participants');
                                    if ($state !== null && $state !== '' && $present !== null && $present !== '') {
                                        $set('is_attendance_matched', (int) $state === (int) $present);
                                    }
                                })
                                ->helperText('Acuan kuota peserta terdaftar.'),

                            TextInput::make('present_participants')
                                ->label('Total Peserta Hadir (Pengawas)')
                                ->placeholder('Contoh: 48')
                                ->numeric()
                                ->minValue(0)
                                ->suffix('peserta')
                                ->live(debounce: 200)
                                ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                    $registered = $get('registered_participants');
                                    if ($state !== null && $state !== '' && $registered !== null && $registered !== '') {
                                        $set('is_attendance_matched', (int) $registered === (int) $state);
                                    }
                                })
                                ->helperText('Jumlah peserta aktual yang hadir.'),

                            Select::make('is_attendance_matched')
                                ->label('Kesesuaian Kehadiran')
                                ->options([
                                    1 => 'Sesuai (Seluruh peserta terdaftar hadir)',
                                    0 => 'Tidak Sesuai (Ada peserta tidak hadir / selisih)',
                                ])
                                ->native(false)
                                ->placeholder('Belum diverifikasi pengawas')
                                ->helperText('Otomatis menyesuaikan dari jumlah terdaftar & hadir.'),

                            Placeholder::make('participation_crosscheck')
                                ->label('Hasil Cross-Check Partisipasi Kuesioner')
                                ->content(function (Get $get, ?AssessmentSession $record): string {
                                    $registered = $get('registered_participants');
                                    $present = $get('present_participants');
                                    $registeredNum = ($registered !== null && $registered !== '') ? (int) $registered : $record?->registered_participants;
                                    $presentNum = ($present !== null && $present !== '') ? (int) $present : $record?->present_participants;
                                    $respondedNum = $record ? $record->submissions()->where('respondent_type', 'peserta')->count() : 0;

                                    $denom = ($presentNum !== null && $presentNum > 0) ? $presentNum : (($registeredNum !== null && $registeredNum > 0) ? $registeredNum : null);
                                    $pct = $denom ? round(($respondedNum / $denom) * 100, 1) : null;

                                    $parts = [
                                        'Terdaftar: '.($registeredNum !== null ? number_format($registeredNum, 0, ',', '.') : '—'),
                                        'Hadir: '.($presentNum !== null ? number_format($presentNum, 0, ',', '.') : '—'),
                                        'Mengisi Kuesioner: '.number_format($respondedNum, 0, ',', '.').' peserta',
                                    ];
                                    if ($pct !== null) {
                                        $parts[] = "Tingkat Partisipasi: {$pct}%";
                                    }

                                    return implode(' · ', $parts);
                                })
                                ->columnSpanFull(),

                            Textarea::make('attendance_notes')
                                ->label('Catatan Kehadiran / Agenda (Opsional)')
                                ->placeholder('Contoh: 2 peserta berhalangan hadir karena sakit / tugas dinas.')
                                ->rows(2)
                                ->autosize()
                                ->maxLength(1000)
                                ->columnSpanFull(),
                        ])
                        ->columns(3),

                    Section::make(fn (Get $get): string => $get('delivery_mode') === 'online'
                        ? 'Penyelenggara, Pengawas BreakoutRoom & Tim Kendala (Online)'
                        : 'Penyelenggara, Pengawas Ujian & Tim Pelaksana (Daerah)')
                        ->icon('heroicon-o-shield-check')
                        ->description(fn (Get $get): string => $get('delivery_mode') === 'online'
                            ? 'Daftar Pengawas BreakoutRoom dan Tim Penanganan Kendala yang akan tampil pada dropdown kuesioner Peserta Ujian Online.'
                            : 'Daftar Pengawas Ujian dan Penyelenggara yang bertugas pada pelaksanaan Ujian Daerah.')
                        ->schema([
                            TagsInput::make('metadata.proctors')
                                ->label(fn (Get $get): string => $get('delivery_mode') === 'online'
                                    ? 'Daftar Nama Pengawas Utama di BreakoutRoom (Dropdown Peserta)'
                                    : 'Daftar Nama Pengawas Ujian (Dropdown Peserta & Penyelenggara)')
                                ->placeholder('Ketik nama pengawas lalu tekan Enter (bisa lebih dari 1)…')
                                ->helperText('Peserta akan memilih nama pengawas dari daftar dropdown ini.')
                                ->columnSpanFull(),

                            TagsInput::make('metadata.issue_handlers')
                                ->label('Daftar Tim / Petugas Penanganan Kendala (Khusus Ujian Online)')
                                ->placeholder('Ketik nama petugas/tim kendala lalu tekan Enter…')
                                ->visible(fn (Get $get): bool => $get('delivery_mode') === 'online')
                                ->helperText('Muncul sebagai pilihan dropdown saat peserta memilih "Ya, terdapat kendala".')
                                ->columnSpanFull(),

                            Select::make('pengawas_ids')
                                ->label('Kaitkan Akun Pengawas Terdaftar (Opsional)')
                                ->options(fn (?AssessmentSession $record): array => self::staffOptions('pengawas', $record))
                                ->multiple()->searchable()->preload()->native(false)
                                ->helperText('Otomatis masuk ke dalam pilihan dropdown pengawas.'),

                            Select::make('pelaksana_ids')
                                ->label('Kaitkan Akun Penyelenggara Terdaftar (Opsional)')
                                ->options(fn (?AssessmentSession $record): array => self::staffOptions('pelaksana', $record))
                                ->multiple()->searchable()->preload()->native(false)
                                ->visible(fn (Get $get): bool => $get('delivery_mode') === 'ujian_daerah')
                                ->helperText('Opsional jika penyelenggara mengisi langsung melalui akun portal.'),

                            Placeholder::make('onsite_locations_summary')
                                ->label('Daftar Lokasi TUK Terdeteksi dari Import')
                                ->visible(fn (Get $get): bool => $get('delivery_mode') === 'ujian_daerah')
                                ->content(fn (?AssessmentSession $record): string => ! empty($record?->metadata['locations'])
                                    ? implode(' · ', (array) $record->metadata['locations'])
                                    : 'Otomatis direkap dari kolom "Lokasi Pelaksanaan Uji" saat import.'),

                            Placeholder::make('online_institutions_summary')
                                ->label('Jumlah Instansi Peserta Terdeteksi')
                                ->visible(fn (Get $get): bool => $get('delivery_mode') === 'online')
                                ->content(fn (?AssessmentSession $record): string => isset($record?->metadata['institutions_count'])
                                    ? number_format((int) $record->metadata['institutions_count'], 0, ',', '.').' instansi'
                                    : 'Otomatis direkap dari kolom "Asal Instansi" saat import.'),
                        ])
                        ->columns(2),
                ])->columnSpan([
                    'default' => 1,
                    'xl' => 8,
                ]),

                View::make('filament.resources.assessment-sessions.partials.calendar-side-widget')
                    ->columnSpan([
                        'default' => 1,
                        'xl' => 4,
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function staffOptions(string $role, ?AssessmentSession $record): array
    {
        $users = User::role($role)
            ->where('account_status', 'approved')
            ->get(['id', 'name']);

        if ($record) {
            $assignedUsers = $role === 'pengawas'
                ? $record->pengawas()->get(['users.id', 'users.name'])
                : $record->pelaksana()->get(['users.id', 'users.name']);

            $users = $users->concat($assignedUsers)->unique('id');
        }

        return $users
            ->sortBy('name')
            ->mapWithKeys(fn (User $user): array => [$user->id => $user->name])
            ->all();
    }
}
