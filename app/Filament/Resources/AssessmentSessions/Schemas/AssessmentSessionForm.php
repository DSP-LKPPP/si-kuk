<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Schemas;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Models\AssessmentSession;
use App\Models\User;
use App\Support\NonLevelOneClusterCatalog;
use Carbon\CarbonInterface;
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
use Spatie\Permission\Models\Role;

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
                    Section::make('Detail Acara & Jadwal Kalender')
                        ->icon('heroicon-o-calendar-days')
                        ->description(fn (Get $get, ?AssessmentSession $record): string => $record?->isManagedByMetabase()
                            ? 'Terkunci karena datanya milik PPSDM dan hanya berubah lewat penarikan dari Metabase. Detail lokasi tetap bisa diisi di sini.'
                            : (TukType::isOnline($get('delivery_mode'))
                            ? 'Atur judul pelaksanaan daring, rentang waktu mulai–selesai pada kalender, serta skema ujian.'
                            : 'Atur nama instansi Pelaksana Uji Kompetensi, jadwal mulai–selesai pada kalender, lokasi TUK, dan skema ujian.'))
                        ->schema([
                            TextInput::make('name')
                                ->label(fn (Get $get): string => TukType::isOnline($get('delivery_mode'))
                                    ? 'Judul Acara / Data Pelaksanaan Ujian'
                                    : 'Judul Acara / Pelaksana Uji Kompetensi')
                                ->placeholder(fn (Get $get): string => TukType::isOnline($get('delivery_mode'))
                                    ? 'Contoh: Ujian Khusus Satu Instansi'
                                    : 'Contoh: Balai Diklat Aparatur KKP / LPKN / DPD IAPI JATIM')
                                ->prefixIcon('heroicon-o-bookmark-square')
                                ->disabled(self::isLockedByMetabase(...))
                                ->required()
                                ->maxLength(255)
                                ->live(debounce: 250)
                                ->afterStateUpdated(fn (?string $state, Set $set, ?AssessmentSession $record) => $set(
                                    'code',
                                    AssessmentSession::uniqueCodeFromName($state ?? '', $record?->getKey()),
                                ))
                                ->columnSpanFull(),

                            Select::make('delivery_mode')
                                ->label('Jenis TUK')
                                ->prefixIcon('heroicon-o-building-office-2')
                                ->disabled(self::isLockedByMetabase(...))
                                ->options(fn (?AssessmentSession $record): array => $record === null || TukType::tryFrom((string) $record->delivery_mode) !== null
                                    ? TukType::options()
                                    : TukType::optionsWithLegacy())
                                ->native(false)
                                ->live()
                                ->required()
                                ->helperText(fn (Get $get): string => $get('delivery_mode') === 'online'
                                    ? 'Data lama: hanya diisi Peserta.'
                                    : 'Kuesioner diisi Peserta, Penyelenggara, dan Pengawas.'),

                            DatePicker::make('metadata.assessment_date')
                                ->label('Tanggal Pelaksanaan')
                                ->placeholder('Otomatis dari kolom Tanggal Pelaksanaan saat import / pilih tanggal')
                                ->prefixIcon('heroicon-o-calendar-days')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->format('Y-m-d')
                                ->live()
                                ->hidden(self::isLockedByMetabase(...))
                                ->helperText('Diambil dari kolom "Tanggal Pelaksanaan" pada hasil import (bukan dari Timestamp).')
                                ->columnSpanFull(),

                            DateTimePicker::make('starts_at')
                                ->label('Waktu Mulai Pelaksanaan (Opsional / Nullable)')
                                ->placeholder('Kosongkan jika hanya memakai Tanggal Pelaksanaan')
                                ->prefixIcon('heroicon-o-calendar')
                                ->disabled(self::isLockedByMetabase(...))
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
                                ->disabled(self::isLockedByMetabase(...))
                                ->native(false)
                                ->displayFormat('d/m/Y H:i')
                                ->seconds(false)
                                ->nullable()
                                ->live()
                                ->after('starts_at')
                                ->helperText('Jam selesai ujian. Batas pengisian kuesioner diatur terpisah di bagian Pengaturan Kuesioner.'),

                            TextInput::make('location')
                                ->label('Lokasi Pelaksanaan / TUK')
                                ->placeholder('Contoh: Universitas Negeri Malang / Hotel Sunlake Sunter')
                                ->prefixIcon('heroicon-o-map-pin')
                                ->disabled(self::isLockedByMetabase(...))
                                ->maxLength(255)
                                ->live(debounce: 250)
                                ->visible(fn (Get $get): bool => $get('delivery_mode') !== 'online')
                                ->helperText('Otomatis terisi dari lokasi TUK pada file import jika dikosongkan.')
                                ->columnSpanFull(),

                            TextInput::make('location_detail')
                                ->label('Detail Lokasi Ujian')
                                ->placeholder('Contoh: Ruang Cakrawala, Hotel Contoh, Kabupaten Banyumas')
                                ->prefixIcon('heroicon-o-map')
                                ->maxLength(255)
                                ->visible(fn (Get $get): bool => $get('delivery_mode') !== 'online')
                                ->helperText('Diisi manual dari dokumen ujian. Dipakai menggantikan lokasi di atas dan tidak berubah saat jadwal ditarik ulang.')
                                ->columnSpanFull(),

                            Select::make('exam_scheme')
                                ->label('Skema Ujian')
                                ->prefixIcon('heroicon-o-academic-cap')
                                ->disabled(self::isLockedByMetabase(...))
                                ->options(ExamScheme::options())
                                ->live()
                                ->native(false)
                                ->required(fn (?AssessmentSession $record): bool => $record === null || filled($record->exam_scheme))
                                ->helperText('Sesuai skema di Metabase. Kuesioner yang dipakai mengikuti skema ini.')
                                ->columnSpanFull(),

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

                    Section::make('Pengaturan Kuesioner')
                        ->icon('heroicon-o-pencil-square')
                        ->description('Diatur di aplikasi ini dan tidak berubah saat jadwal ditarik ulang dari Metabase.')
                        ->schema(self::questionnaireFields())
                        ->columns(2),

                    Section::make('Kuota Peserta & Verifikasi Kehadiran')
                        ->icon('heroicon-o-user-group')
                        ->description('Pantau kuota peserta terdaftar, jumlah peserta hadir aktual menurut Pengawas, serta rasio pengisian kuesioner.')
                        ->schema([
                            TextInput::make('registered_participants')
                                ->label('Jumlah Peserta Terdaftar')
                                ->disabled(self::isLockedByMetabase(...))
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
                                ->disabled(self::isAttendanceLocked(...))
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
                                ->helperText(fn (?AssessmentSession $record): string => self::isAttendanceLocked($record) ? 'Mengikuti BAP di PPSDM.' : 'Jumlah peserta aktual yang hadir.'),

                            Select::make('is_attendance_matched')
                                ->label('Kesesuaian Kehadiran')
                                ->disabled(self::isAttendanceLocked(...))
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

                    Section::make('Penyelenggara, Pengawas & Tim Pelaksana')
                        ->icon('heroicon-o-shield-check')
                        ->description(fn (Get $get): string => TukType::isOnline($get('delivery_mode'))
                            ? 'Daftar Pengawas BreakoutRoom dan Tim Penanganan Kendala yang akan tampil pada dropdown kuesioner Peserta.'
                            : 'Daftar Pengawas Ujian dan Penyelenggara yang bertugas pada pelaksanaan ujian.')
                        ->schema([
                            TagsInput::make('metadata.proctors')
                                ->label(fn (Get $get): string => TukType::isOnline($get('delivery_mode'))
                                    ? 'Daftar Nama Pengawas Utama di BreakoutRoom (Dropdown Peserta)'
                                    : 'Daftar Nama Pengawas Ujian (Dropdown Peserta & Penyelenggara)')
                                ->placeholder('Ketik nama pengawas lalu tekan Enter (bisa lebih dari 1)…')
                                ->helperText('Peserta akan memilih nama pengawas dari daftar dropdown ini.')
                                ->columnSpanFull(),

                            TagsInput::make('metadata.issue_handlers')
                                ->label('Daftar Tim / Petugas Penanganan Kendala (TUK Sewaktu Tersebar)')
                                ->placeholder('Ketik nama petugas/tim kendala lalu tekan Enter…')
                                ->visible(fn (Get $get): bool => TukType::isOnline($get('delivery_mode')))
                                ->helperText('Muncul sebagai pilihan dropdown saat peserta memilih "Ya, terdapat kendala".')
                                ->columnSpanFull(),

                            Select::make('pengawas_ids')
                                ->label('Akun Pengawas yang Bertugas')
                                ->options(fn (?AssessmentSession $record): array => self::staffOptions('pengawas', $record))
                                ->multiple()->searchable()->preload()->native(false)
                                ->helperText('Hanya akun yang ditugaskan yang bisa membuka kuesioner jadwal ini. Namanya otomatis masuk dropdown pengawas. Pengawas dari PPSDM tidak bisa dilepas di sini.'),

                            Select::make('pelaksana_ids')
                                ->label('Akun Penyelenggara yang Bertugas')
                                ->options(fn (?AssessmentSession $record): array => self::staffOptions('pelaksana', $record))
                                ->multiple()->searchable()->preload()->native(false)
                                ->visible(fn (Get $get): bool => $get('delivery_mode') !== 'online')
                                ->helperText('Hanya akun yang ditugaskan yang bisa membuka kuesioner jadwal ini. Penyelenggara dari PPSDM tidak bisa dilepas di sini.'),

                            Select::make('asesor_ids')
                                ->label('Akun Asesor yang Bertugas')
                                ->options(fn (?AssessmentSession $record): array => self::staffOptions('asesor', $record))
                                ->multiple()->searchable()->preload()->native(false)
                                ->visible(fn (Get $get, ?AssessmentSession $record): bool => self::isNonLevelOne($get('exam_scheme'), $record))
                                ->helperText('Hanya untuk Non Level 1. Tim Layanan tidak perlu ditugaskan.'),

                            Placeholder::make('onsite_locations_summary')
                                ->label('Daftar Lokasi TUK Terdeteksi dari Import')
                                ->visible(fn (Get $get): bool => $get('delivery_mode') !== 'online')
                                ->content(fn (?AssessmentSession $record): string => ! empty($record?->metadata['locations'])
                                    ? implode(' · ', (array) $record->metadata['locations'])
                                    : 'Otomatis direkap dari kolom "Lokasi Pelaksanaan Uji" saat import.'),

                            Placeholder::make('online_institutions_summary')
                                ->label('Jumlah Instansi Peserta Terdeteksi')
                                ->visible(fn (Get $get): bool => TukType::isOnline($get('delivery_mode')))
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
     * Dipakai formulir Ubah dan tombol Atur Kuesioner di halaman detail.
     *
     * @return list<Select|DateTimePicker>
     */
    public static function questionnaireFields(): array
    {
        return [
            Select::make('status')
                ->label('Status Kuesioner')
                ->prefixIcon('heroicon-o-swatch')
                ->options([
                    'open' => '🟢 Dibuka (Berlangsung)',
                    'scheduled' => '🟡 Terjadwal (Mendatang)',
                    'closed' => '⚪ Ditutup (Selesai)',
                    'draft' => '⚪ Draft (Persiapan)',
                    'cancelled' => '🔴 Dibatalkan',
                ])
                ->native(false)
                ->live()
                ->default('open')
                ->required()
                ->helperText('Hanya status Dibuka yang bisa diisi. Status ini juga menentukan warna acara di Kalender Dasbor.'),

            DateTimePicker::make('questionnaire_deadline_at')
                ->label('Kuesioner Ditutup')
                ->placeholder('Otomatis')
                ->prefixIcon('heroicon-o-clock')
                ->native(false)
                ->displayFormat('d/m/Y H:i')
                ->seconds(false)
                ->nullable()
                ->minDate(fn (?AssessmentSession $record): ?CarbonInterface => $record?->starts_at)
                ->validationMessages(['after_or_equal' => 'Waktu tutup tidak boleh sebelum ujian dimulai.'])
                ->helperText(fn (?AssessmentSession $record): string => 'Kosongkan untuk memakai batas otomatis, yaitu '.AssessmentSession::QUESTIONNAIRE_OPEN_DAYS_AFTER_EXAM.' hari setelah ujian selesai'
                    .($record?->automaticQuestionnaireDeadline() !== null ? ' ('.$record->automaticQuestionnaireDeadline()->translatedFormat('d M Y, H:i').')' : '').'; peserta masih bisa mengisi susulan setelahnya. Jika diisi, kuesioner benar-benar ditutup pada waktu itu dan hasil ujian terbuka untuk semua peserta.'),
        ];
    }

    private static function isAttendanceLocked(?AssessmentSession $record): bool
    {
        return $record?->isAttendanceManagedByMetabase() ?? false;
    }

    private static function isLockedByMetabase(?AssessmentSession $record): bool
    {
        return $record?->isManagedByMetabase() ?? false;
    }

    private static function isNonLevelOne(?string $schemeCode, ?AssessmentSession $record): bool
    {
        $levelCode = ExamScheme::tryFrom((string) $schemeCode)?->levelCode() ?? $record?->questionnaireLevel?->code;

        return $levelCode === NonLevelOneClusterCatalog::LEVEL_CODE;
    }

    /**
     * @return array<int, string>
     */
    public static function staffOptions(string $role, ?AssessmentSession $record = null): array
    {
        if (! Role::query()->where('name', $role)->exists()) {
            return [];
        }

        $users = User::role($role)
            ->where('account_status', 'approved')
            ->get(['id', 'name']);

        if ($record) {
            $users = $users->concat($record->staff($role)->get(['users.id', 'users.name']))->unique('id');
        }

        return $users
            ->sortBy('name')
            ->mapWithKeys(fn (User $user): array => [$user->id => $user->name])
            ->all();
    }
}
