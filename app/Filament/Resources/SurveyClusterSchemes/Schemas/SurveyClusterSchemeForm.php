<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Schemas;

use App\Models\SurveyClusterScheme;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SurveyClusterSchemeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas skema')
                ->description('Skema berlaku untuk satu jenis responden. Pilih level agar laporan level tersebut memakai skema ini; kosongkan level bila skema berlaku untuk semua level.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nama skema')
                        ->placeholder('Contoh: Level 2 – Peserta')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('code')
                        ->label('Kode')
                        ->placeholder('Contoh: level_2_peserta')
                        ->required()
                        ->alphaDash()
                        ->maxLength(80)
                        ->unique(ignoreRecord: true),
                    Select::make('audience')
                        ->label('Diisi oleh')
                        ->options(SurveyClusterScheme::AUDIENCES)
                        ->required()
                        ->native(false),
                    Select::make('questionnaire_level_id')
                        ->label('Level kuesioner')
                        ->relationship('level', 'name')
                        ->placeholder('Semua level')
                        ->native(false),
                    TextInput::make('scale_max')
                        ->label('Bobot skala maksimum')
                        ->numeric()
                        ->integer()
                        ->minValue(2)
                        ->maxValue(10)
                        ->default(5)
                        ->required()
                        ->helperText('Dipakai untuk butir skala yang dijawab dengan label (pilihan/kisi), mis. 4 untuk Sangat Tidak Setuju–Sangat Setuju.'),
                    Select::make('numbering')
                        ->label('Nomor pada rincian laporan')
                        ->options([
                            SurveyClusterScheme::NUMBERING_ITEM => 'Nomor/kode butir kluster (mis. 1, 2, 12)',
                            SurveyClusterScheme::NUMBERING_SECTION => 'Diulang dari 1 di tiap bagian pertanyaan',
                        ])
                        ->default(SurveyClusterScheme::NUMBERING_ITEM)
                        ->required()
                        ->native(false),
                    Textarea::make('description')
                        ->label('Keterangan')
                        ->rows(2)
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText('Skema nonaktif tidak dipakai laporan dan tidak ditawarkan di editor template.'),
                ]),
            Section::make('Kluster')
                ->description('Urutan kluster menentukan urutan grafik dan ringkasan laporan. Menghapus kluster membuat pertanyaan yang memakainya menjadi tanpa kluster.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('clusters')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                        ->addActionLabel('Tambah kluster')
                        ->minItems(1)
                        ->columns(2)
                        ->schema([
                            TextInput::make('name')
                                ->label('Nama kluster')
                                ->placeholder('Contoh: Materi Uji Kompetensi')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('code')
                                ->label('Kode')
                                ->placeholder('Contoh: materi')
                                ->required()
                                ->alphaDash()
                                ->maxLength(80)
                                ->distinct(),
                            Textarea::make('description')
                                ->label('Keterangan')
                                ->rows(2)
                                ->columnSpanFull(),
                        ]),
                ]),
            Section::make('Tampilan laporan')
                ->description('Opsional. Kosongkan untuk memakai teks umum dari nama skema.')
                ->columns(2)
                ->columnSpanFull()
                ->collapsed()
                ->schema([
                    TextInput::make('settings.report.overline')->label('Label kecil panel')->placeholder('Contoh: KLUSTER PESERTA LEVEL 2'),
                    TextInput::make('settings.report.title')->label('Judul panel'),
                    Textarea::make('settings.report.subtitle')->label('Penjelasan panel')->rows(2)->columnSpanFull(),
                    TextInput::make('settings.report.sheet')->label('Nama format rekap Excel')->placeholder('Contoh: PESERTA'),
                    TextInput::make('settings.report.cluster_metric')->label('Nama nilai kluster')->placeholder('Nilai kluster'),
                    TextInput::make('settings.report.cluster_formula')->label('Rumus singkat')->columnSpanFull(),
                    KeyValue::make('settings.answer_weights')
                        ->label('Bobot jawaban berlabel')
                        ->keyLabel('Jawaban')
                        ->valueLabel('Bobot')
                        ->helperText('Bobot untuk jawaban skala berupa teks. Bila kosong: Sangat Tidak Setuju = 1, Tidak Setuju = 2, Setuju = 3, Sangat Setuju = 4.')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
