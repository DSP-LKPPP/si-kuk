<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Schemas;

use App\Support\OtherChoiceAnswer;
use App\Support\RespondentType;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class SurveyFormForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi form')
                ->description('Atur nama, tujuan, dan siapa yang akan mengisi form ini.')
                ->schema([
                    TextInput::make('name')->label('Nama form')->placeholder('Contoh: Evaluasi Uji Kompetensi')->required()->maxLength(255)->columnSpanFull(),
                    Select::make('assessment_session_id')->label('Data Pelaksana Ujian terkait (Opsional)')->relationship('assessmentSession', 'name')->searchable()->preload()->helperText('Kosongkan jika form ini dipakai sebagai Template Umum lintas Pelaksana Uji Kompetensi.'),
                    Select::make('audience')->label('Diisi oleh')->options(RespondentType::FORM_LABELS)->live()->native(false)->required()->helperText('Pilih siapa yang akan mengisi form ini.'),
                    RichEditor::make('description')->label('Petunjuk untuk pengisi')->placeholder('Jelaskan tujuan form atau cara mengisinya…')->toolbarButtons([['bold', 'italic', 'underline', 'strike', 'link'], ['bulletList', 'orderedList'], ['attachFiles'], ['undo', 'redo']])->fileAttachmentsDisk('public')->fileAttachmentsDirectory('survey-form-content')->columnSpanFull(),
                ])->columns(1),

            Section::make('Template Atribut Melekat & Tabel Kendala Terstruktur (Otomatis)')
                ->description('Atribut profil responden dan kendala ujian di bawah ini sudah distandarisasi menjadi kolom & tabel ter-index di database. Anda TIDAK perlu membuatnya ulang sebagai butir pertanyaan di bawah.')
                ->schema([
                    Placeholder::make('normalized_template_fields')
                        ->label('Kolom Identitas & Pelaksanaan Melekat (Tabel survey_submissions)')
                        ->content(fn (Get $get): string => match ($get('audience')) {
                            'pengawas' => 'Timestamp Mengisi · Tanggal Pelaksanaan · Nama Pengawas Ujian · Pelaksana Uji Kompetensi · Lokasi Pelaksanaan (TUK)',
                            'pelaksana' => 'Timestamp Mengisi · Pelaksana Uji Kompetensi · Tanggal Pelaksanaan · Pengawas Ujian · Pengajar/Fasilitator Pelatihan · Lokasi Pelaksanaan (TUK)',
                            'asesor' => 'Timestamp Mengisi · Email · Nama Asesor · Asal Instansi · Skema Uji Kompetensi · Periode/Batch · Lokasi Pelaksanaan Ujian · Tanggal Mulai & Selesai Asesmen',
                            'tim_layanan' => 'Timestamp Mengisi · Email · Skema Uji Kompetensi · Periode/Batch · Lokasi Pelaksanaan Ujian · Tanggal Mulai & Selesai Pelaksanaan Ujian',
                            default => 'Timestamp Mengisi · Email · Nama Lengkap · NIK/NIP · Tanggal Pelaksanaan · Lokasi Ujian/TUK · Pelaksana / Data Pelaksanaan Ujian · Asal Instansi · Usia · Pekerjaan · Pendidikan Terakhir · Nama Pengawas Ujian/BreakoutRoom',
                        }),
                    Placeholder::make('normalized_issue_table')
                        ->label('Tabel Kendala Terpisah (Tabel survey_submission_issues)')
                        ->content('Apakah Ada Kendala (Ya/Tidak) · Siapa yang Menangani Kendala (Pengawas Penanganan Kendala) · Detail / Catatan Kendala yang Dialami'),
                ])->columns(2),

            Section::make('Pembuat pertanyaan')
                ->description('Setiap kartu adalah satu pertanyaan. Pilih jenis jawaban; kolom yang diperlukan akan muncul otomatis. Kode dan nomor urut dikelola sistem.')
                ->schema([
                    Repeater::make('builder_sections')->label('Bagian form')->schema([
                        Hidden::make('id'),
                        Textarea::make('title')->label('Judul bagian')->placeholder('Contoh: Penilaian pelaksanaan')->default('Pertanyaan')->required()->maxLength(5000)->rows(1)->autosize()->columnSpanFull(),
                        Textarea::make('description')->label('Keterangan bagian')->placeholder('Opsional: jelaskan konteks bagian ini. Teks panjang akan mengikuti tinggi isinya.')->maxLength(20000)->rows(2)->autosize()->columnSpanFull(),
                        Repeater::make('questions')->label('Pertanyaan')->schema([
                            Hidden::make('id'),
                            Textarea::make('label')->label('Pertanyaan')->placeholder(fn (Get $get): string => match ($get('type')) {
                                'textarea' => 'Contoh: Ceritakan pengalaman Anda secara lengkap…',
                                'radio' => 'Contoh: Apakah kegiatan berjalan sesuai jadwal?',
                                'checkbox' => 'Contoh: Fasilitas apa saja yang digunakan?',
                                'select' => 'Contoh: Pilih program keahlian Anda',
                                'date' => 'Contoh: Kapan kegiatan dilaksanakan?',
                                'time' => 'Contoh: Pukul berapa kegiatan dimulai?',
                                'file' => 'Contoh: Unggah bukti atau dokumen pendukung',
                                'linear_scale' => 'Contoh: Seberapa puas Anda dengan layanan ini?',
                                'rating' => 'Contoh: Berikan penilaian untuk pelaksanaan kegiatan',
                                'multiple_grid' => 'Contoh: Beri penilaian untuk setiap aspek berikut',
                                'checkbox_grid' => 'Contoh: Pilih semua pilihan yang sesuai pada setiap aspek',
                                default => 'Tulis pertanyaan yang ingin diajukan…',
                            })->rows(2)->autosize()->required()->maxLength(5000)->columnSpanFull(),
                            Select::make('type')->label('Jenis jawaban')->options([
                                'text' => 'Jawaban singkat', 'textarea' => 'Paragraf', 'radio' => 'Pilihan ganda',
                                'checkbox' => 'Kotak centang', 'select' => 'Drop-down', 'file' => 'Upload file',
                                'linear_scale' => 'Skala linier', 'rating' => 'Rating',
                                'multiple_grid' => 'Kisi pilihan ganda', 'checkbox_grid' => 'Petak kotak centang',
                                'date' => 'Tanggal', 'time' => 'Waktu', 'number' => 'Angka',
                            ])->default('text')->live()->native(false)->required()->columnSpan(2),
                            Toggle::make('is_required')->label('Wajib diisi')->default(true)->inline(false),
                            RichEditor::make('help_text')->label('Deskripsi / keterangan (opsional)')->placeholder('Tambahkan penjelasan. Bisa memakai bold, italic, daftar, tautan, atau gambar.')->toolbarButtons([['bold', 'italic', 'underline', 'strike', 'link'], ['bulletList', 'orderedList'], ['attachFiles'], ['undo', 'redo']])->fileAttachmentsDisk('public')->fileAttachmentsDirectory('survey-question-content')->columnSpanFull(),
                            Toggle::make('config._ui_image')->label('Sisipkan gambar')->hiddenLabel()->onIcon('heroicon-o-photo')->offIcon('heroicon-o-photo')->live()->dehydrated(false)->default(fn (Get $get): bool => filled($get('config.image')))->extraAttributes(['title' => 'Klik untuk menampilkan atau menyembunyikan input gambar'])->columnSpanFull(),
                            FileUpload::make('config.image')->label('Gambar pertanyaan')->image()->disk('public')->directory('survey-question-images')->visibility('public')->imageEditor()->maxSize(5120)->helperText('Opsional · format gambar umum · maksimal 5 MB.')->visible(fn (Get $get): bool => (bool) $get('config._ui_image'))->columnSpanFull(),
                            Toggle::make('config._ui_video')->label('Sisipkan video')->hiddenLabel()->onIcon('heroicon-o-video-camera')->offIcon('heroicon-o-video-camera')->live()->dehydrated(false)->default(fn (Get $get): bool => filled($get('config.video_url')))->extraAttributes(['title' => 'Klik untuk menampilkan atau menyembunyikan input video'])->columnSpanFull(),
                            TextInput::make('config.video_url')->label('Tautan video')->placeholder('Tempel tautan YouTube atau video publik…')->url()->maxLength(2048)->visible(fn (Get $get): bool => (bool) $get('config._ui_video'))->columnSpanFull(),
                            Toggle::make('config._ui_placeholder')->label('Placeholder jawaban')->hiddenLabel()->onIcon('heroicon-o-chat-bubble-left-ellipsis')->offIcon('heroicon-o-chat-bubble-left-ellipsis')->live()->dehydrated(false)->default(fn (Get $get): bool => filled($get('config.placeholder')))->visible(fn (Get $get): bool => in_array($get('type'), ['text', 'textarea', 'number'], true))->extraAttributes(['title' => 'Klik untuk menampilkan atau menyembunyikan pengaturan placeholder'])->columnSpanFull(),
                            TextInput::make('config.placeholder')->label('Contoh teks di kolom jawaban')->placeholder(fn (Get $get): string => match ($get('type')) {
                                'textarea' => 'Contoh: Ceritakan pengalaman Anda secara rinci…', 'number' => 'Contoh: Masukkan jumlah, misalnya 10…',
                                default => 'Contoh: Ketik nama atau jawaban singkat Anda…',
                            })->visible(fn (Get $get): bool => in_array($get('type'), ['text', 'textarea', 'number'], true) && (bool) $get('config._ui_placeholder'))->columnSpanFull(),
                            Repeater::make('options')->label('Pilihan jawaban')->schema([Hidden::make('id'), TextInput::make('label')->label('Teks pilihan')->placeholder('Contoh: Sangat Baik')->required()->maxLength(255)])->defaultItems(2)->minItems(2)->addActionLabel('Tambah pilihan')->reorderable()->visible(fn (Get $get): bool => in_array($get('type'), ['radio', 'checkbox', 'select'], true))->columnSpanFull(),
                            Toggle::make('config.allow_other')->label('Tambahkan opsi "Lainnya" dengan isian singkat')->helperText('Responden dapat memilih "Lainnya" lalu menuliskan jawabannya sendiri, seperti opsi "Lainnya:" di Google Form.')->live()->default(false)->visible(fn (Get $get): bool => in_array($get('type'), OtherChoiceAnswer::CHOICE_TYPES, true))->columnSpanFull(),
                            TextInput::make('config.other_placeholder')->label('Placeholder isian "Lainnya"')->placeholder(OtherChoiceAnswer::DEFAULT_PLACEHOLDER)->maxLength(255)->visible(fn (Get $get): bool => in_array($get('type'), OtherChoiceAnswer::CHOICE_TYPES, true) && (bool) $get('config.allow_other'))->columnSpanFull(),
                            Section::make('Pengaturan skala')->schema([
                                Select::make('config.scale_min')->label('Nilai minimum')->options([0 => '0', 1 => '1'])->default(1)->required(),
                                Select::make('config.scale_max')->label('Nilai maksimum')->options([3 => '3', 4 => '4', 5 => '5', 7 => '7', 10 => '10'])->default(5)->required(),
                                TextInput::make('config.min_label')->label('Label minimum')->placeholder('Contoh: Sangat tidak puas')->maxLength(100),
                                TextInput::make('config.max_label')->label('Label maksimum')->placeholder('Contoh: Sangat puas')->maxLength(100),
                            ])->columns(1)->visible(fn (Get $get): bool => $get('type') === 'linear_scale'),
                            Section::make('Pengaturan rating')->schema([
                                Select::make('config.rating_max')->label('Jumlah bintang')->options([3 => '3 bintang', 4 => '4 bintang', 5 => '5 bintang', 10 => '10 poin'])->default(5)->required(),
                            ])->visible(fn (Get $get): bool => $get('type') === 'rating'),
                            Section::make('Baris dan kolom kisi')->description('Tambahkan aspek sebagai baris dan pilihan jawaban sebagai kolom.')->schema([
                                Repeater::make('config.grid_rows')->label('Baris / aspek')->schema([TextInput::make('label')->label('Aspek')->placeholder('Contoh: Ketepatan waktu')->required()->maxLength(255)])->defaultItems(2)->minItems(1)->addActionLabel('Tambah baris')->reorderable(),
                                Repeater::make('config.grid_columns')->label('Kolom / pilihan')->schema([TextInput::make('label')->label('Pilihan')->placeholder('Contoh: Sangat Baik')->required()->maxLength(255)])->defaultItems(2)->minItems(2)->addActionLabel('Tambah kolom')->reorderable(),
                            ])->visible(fn (Get $get): bool => in_array($get('type'), ['multiple_grid', 'checkbox_grid'], true))->columnSpanFull(),
                            Section::make('Batas upload')->schema([
                                Select::make('config.file_kind')->label('Jenis file')->options(['any' => 'Semua jenis file', 'image' => 'Gambar saja', 'document' => 'Dokumen (PDF/Word)'])->default('any')->required(),
                                Select::make('config.max_file_size')->label('Ukuran maksimal')->options([2 => '2 MB', 5 => '5 MB', 10 => '10 MB', 20 => '20 MB'])->default(5)->required(),
                            ])->columns(1)->visible(fn (Get $get): bool => $get('type') === 'file'),
                        ])->defaultItems(1)->minItems(1)->columns(1)->addActionLabel('＋ Tambah pertanyaan')->reorderable()->collapsible()->cloneable()->itemLabel(fn (array $state): ?string => filled($state['label'] ?? null) ? strip_tags((string) $state['label']) : 'Pertanyaan baru')->columnSpanFull(),
                    ])->defaultItems(1)->minItems(1)->addActionLabel('＋ Tambah bagian baru')->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? (string) $state['title'] : 'Bagian baru')->columnSpanFull(),
                ]),
        ]);
    }
}
