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
use Filament\Forms\Components\TagsInput;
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
            Section::make(fn (Get $get): string => $get('delivery_mode') === 'online'
                ? 'Identitas Data Pelaksanaan Ujian (Online)'
                : 'Identitas Pelaksana Uji Kompetensi (Onsite / Daerah)')
                ->description(fn (Get $get): string => $get('delivery_mode') === 'online'
                    ? 'Data utama untuk pelaksanaan daring adalah kategori "Data pelaksanaan Ujian" dan hanya mencakup kuesioner Peserta.'
                    : 'Data utama untuk pelaksanaan tatap muka/daerah adalah instansi "Pelaksana Uji Kompetensi" yang mencakup kuesioner Peserta, Pengawas, dan Penyelenggara.')
                ->schema([
                    Select::make('delivery_mode')
                        ->label('Mode Pelaksanaan')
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
                            : 'Menampilkan tab Respon Peserta, Pengawas, dan Penyelenggara.'),
                    TextInput::make('name')
                        ->label(fn (Get $get): string => $get('delivery_mode') === 'online'
                            ? 'Data Pelaksanaan Ujian'
                            : 'Pelaksana Uji Kompetensi')
                        ->placeholder(fn (Get $get): string => $get('delivery_mode') === 'online'
                            ? 'Contoh: Ujian Khusus satu Instansi'
                            : 'Contoh: Balai Diklat Aparatur KKP / LPKN / DPD IAPI JATIM')
                        ->required()
                        ->maxLength(255)
                        ->live(debounce: 250)
                        ->afterStateUpdated(fn (?string $state, Set $set, ?AssessmentSession $record) => $set(
                            'code',
                            AssessmentSession::uniqueCodeFromName($state ?? '', $record?->getKey()),
                        )),
                    Select::make('questionnaire_type_id')
                        ->label('Jenis Kuesioner')
                        ->options(fn (): array => QuestionnaireType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->preload()->native(false)->required(),
                    Select::make('questionnaire_level_id')
                        ->label('Level Kuesioner')
                        ->options(fn (): array => QuestionnaireLevel::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                        ->searchable()->preload()->native(false)->required(),
                    TextInput::make('code')
                        ->label('Kode Unik (Slug)')
                        ->placeholder('Terbentuk otomatis')
                        ->readOnly()
                        ->required()
                        ->maxLength(80)
                        ->helperText('Digunakan untuk mencocokkan nama Pelaksana / Data Pelaksanaan secara otomatis saat import agar tidak terjadi duplikasi.'),
                    TextInput::make('location')
                        ->label('Lokasi Pelaksanaan / TUK')
                        ->placeholder('Contoh: Universitas Negeri Malang / Hotel Sunlake Sunter')
                        ->maxLength(255)
                        ->visible(fn (Get $get): bool => $get('delivery_mode') === 'ujian_daerah')
                        ->helperText('Otomatis terisi dari lokasi TUK pada file import jika dikosongkan.'),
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
                        ->helperText('Acuan kuota peserta terdaftar untuk dievaluasi terhadap jumlah hadir & pengisi kuesioner.'),
                ])->columns(2),

            Section::make('Verifikasi Kehadiran Pengawas & Evaluasi Partisipasi Kuesioner')
                ->description('Pengawas mengisi jumlah total peserta yang hadir dan memverifikasi kesesuaiannya agar dapat dilakukan cross-check dengan jumlah peserta yang mengisi kuesioner.')
                ->schema([
                    TextInput::make('present_participants')
                        ->label('Total Peserta Hadir (Diisi Pengawas)')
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
                        ->helperText('Jumlah peserta aktual yang hadir saat pelaksanaan ujian.'),
                    Select::make('is_attendance_matched')
                        ->label('Kesesuaian Kehadiran Peserta')
                        ->options([
                            1 => 'Sesuai (Seluruh peserta terdaftar hadir)',
                            0 => 'Tidak Sesuai (Ada peserta tidak hadir / selisih)',
                        ])
                        ->native(false)
                        ->placeholder('Belum diverifikasi pengawas')
                        ->helperText('Otomatis menyesuaikan jika jumlah terdaftar & hadir diisi, atau pilih manual.'),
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
                        }),
                    Textarea::make('attendance_notes')
                        ->label('Catatan Kehadiran Pengawas (Opsional)')
                        ->placeholder('Contoh: 2 peserta berhalangan hadir karena sakit / tugas dinas.')
                        ->rows(2)
                        ->autosize()
                        ->maxLength(1000)
                        ->columnSpanFull(),
                ])->columns(3),

            Section::make('Jadwal pelaksanaan')
                ->description('Tentukan waktu mulai dan selesai agenda ini, lalu pilih status pelaksanaannya.')
                ->schema([
                    DateTimePicker::make('starts_at')
                        ->label('Mulai')
                        ->placeholder('Pilih tanggal dan waktu mulai')
                        ->native(false)
                        ->displayFormat('d/m/Y H:i')
                        ->seconds(false)
                        ->required()
                        ->helperText('Tanggal dan waktu dimulainya pelaksanaan.'),
                    DateTimePicker::make('ends_at')
                        ->label('Selesai')
                        ->placeholder('Pilih tanggal dan waktu selesai')
                        ->native(false)
                        ->displayFormat('d/m/Y H:i')
                        ->seconds(false)
                        ->required()
                        ->after('starts_at')
                        ->helperText('Harus setelah waktu mulai.'),
                    Select::make('status')
                        ->label('Status agenda')
                        ->options([
                            'draft' => 'Draft',
                            'scheduled' => 'Terjadwal',
                            'open' => 'Dibuka',
                            'closed' => 'Ditutup',
                            'cancelled' => 'Dibatalkan',
                        ])
                        ->native(false)
                        ->default('open')
                        ->required()
                        ->helperText('Pilih Terjadwal untuk agenda mendatang atau Dibuka saat pelaksanaan berlangsung.')
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make(fn (Get $get): string => $get('delivery_mode') === 'online'
                ? 'Master Dropdown Pengawas BreakoutRoom & Tim Kendala (Ujian Online)'
                : 'Master Dropdown Pengawas Ujian & Tim Pelaksana (Ujian Daerah)')
                ->description(fn (Get $get): string => $get('delivery_mode') === 'online'
                    ? 'Pengawas BreakoutRoom dan Tim Penanganan Kendala adalah dua daftar berbeda yang khusus dipilih Peserta melalui dropdown pada Ujian Online.'
                    : 'Daftar Nama Pengawas Ujian di bawah ini akan menjadi pilihan Dropdown bagi Peserta dan Penyelenggara pada Ujian Daerah.')
                ->schema([
                    TagsInput::make('metadata.proctors')
                        ->label(fn (Get $get): string => $get('delivery_mode') === 'online'
                            ? 'Daftar Nama Pengawas Utama di BreakoutRoom (Dropdown Peserta)'
                            : 'Daftar Nama Pengawas Ujian (Dropdown Peserta & Penyelenggara)')
                        ->placeholder('Ketik nama pengawas lalu tekan Enter (bisa lebih dari 1)…')
                        ->helperText('Peserta akan memilih nama pengawas dari daftar dropdown ini dan tidak dapat mengetik manual.')
                        ->columnSpanFull(),
                    TagsInput::make('metadata.issue_handlers')
                        ->label('Daftar Tim / Petugas Penanganan Kendala (Khusus Ujian Online)')
                        ->placeholder('Ketik nama petugas/tim kendala lalu tekan Enter…')
                        ->visible(fn (Get $get): bool => $get('delivery_mode') === 'online')
                        ->helperText('Khusus Ujian Online: Daftar ini terpisah dari Pengawas BreakoutRoom dan muncul sebagai dropdown saat peserta memilih "Ya, terdapat kendala".')
                        ->columnSpanFull(),
                    Select::make('pengawas_ids')
                        ->label('Kaitkan Akun Pengawas Terdaftar (Opsional)')
                        ->options(fn (): array => User::role('pengawas')->where('account_status', 'approved')->orderBy('name')->pluck('name', 'id')->all())
                        ->multiple()->searchable()->preload()->native(false)
                        ->helperText('Nama akun pengawas yang dipilih di sini juga otomatis masuk ke dalam pilihan dropdown pengawas.'),
                    Select::make('pelaksana_ids')
                        ->label('Kaitkan Akun Penyelenggara Terdaftar (Opsional)')
                        ->options(fn (): array => User::role('pelaksana')->where('account_status', 'approved')->orderBy('name')->pluck('name', 'id')->all())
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

        ]);
    }
}
