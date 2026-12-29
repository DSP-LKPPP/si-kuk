<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Schemas;

use App\Models\QuestionnaireLevel;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use Filament\Actions\Action;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class SurveyClusterSchemeForm
{
    /** Pilihan "semua kuesioner"; disimpan sebagai level kosong. */
    public const ALL_LEVELS = 'semua';

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Untuk kuesioner yang mana?')
                ->description('Pilih kuesioner dan pengisinya. Nama terisi otomatis dan masih bisa diubah.')
                ->icon('heroicon-o-clipboard-document-list')
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('questionnaire_level_id')
                        ->label('Kuesioner')
                        ->options(fn (?SurveyClusterScheme $record): array => self::levelOptions($record))
                        ->formatStateUsing(fn (mixed $state, string $operation): mixed => $state ?? ($operation === 'create' ? null : self::ALL_LEVELS))
                        ->dehydrateStateUsing(fn (mixed $state): ?int => self::levelId($state))
                        ->inline()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (mixed $state, mixed $old, Get $get, Set $set) => self::refreshSuggestedName($get, $set, $old, $get('audience'))),
                    ToggleButtons::make('audience')
                        ->label('Diisi oleh')
                        ->options(SurveyClusterScheme::AUDIENCES)
                        ->inline()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (mixed $state, mixed $old, Get $get, Set $set) => self::refreshSuggestedName($get, $set, $get('questionnaire_level_id'), $old))
                        ->helperText(fn (Get $get, ?SurveyClusterScheme $record): ?string => self::duplicateNotice($get, $record)),
                    TextInput::make('name')
                        ->label('Nama')
                        ->placeholder('Terisi otomatis, mis. Level 1 – Peserta')
                        ->required()
                        ->maxLength(255),
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true)
                        ->hiddenOn('create')
                        ->helperText('Matikan bila kelompok ini tidak lagi dipakai di laporan dan pilihan template.'),
                ]),
            Section::make('Daftar kluster')
                ->description('Kluster adalah topik penilaian, misalnya "Materi Ujian" atau "Pengawas Ujian". Geser baris untuk mengatur urutan tampil di laporan.')
                ->icon('heroicon-o-squares-2x2')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('clusters')
                        ->hiddenLabel()
                        ->relationship(modifyQueryUsing: fn (Builder $query): Builder => $query->withCount([
                            'questions' => fn (Builder $questions): Builder => $questions->inLatestTemplateVersion(),
                        ]))
                        ->orderColumn('sort_order')
                        ->addActionLabel('Tambah kluster')
                        ->minItems(1)
                        ->validationMessages(['min' => 'Tambahkan minimal satu kluster.'])
                        ->table(fn (string $operation): array => [
                            TableColumn::make('Nama kluster')->markAsRequired(),
                            TableColumn::make('Penjelasan (opsional)'),
                            ...($operation === 'create' ? [] : [TableColumn::make('Dipakai')->width('9rem')]),
                        ])
                        ->schema([
                            TextInput::make('name')
                                ->label('Nama kluster')
                                ->placeholder('Contoh: Materi Ujian')
                                ->required()
                                ->distinct()
                                ->validationMessages(['distinct' => 'Nama kluster ini sudah ada di daftar.'])
                                ->maxLength(255),
                            TextInput::make('description')
                                ->label('Penjelasan')
                                ->placeholder('Boleh dikosongkan')
                                ->maxLength(1000),
                            TextEntry::make('usage')
                                ->label('Dipakai')
                                ->hiddenOn('create')
                                ->badge()
                                ->state(fn (?SurveyCluster $record): string => $record?->exists ? ((int) $record->questions_count).' pertanyaan' : 'Baru')
                                ->color(fn (?SurveyCluster $record): string => (int) $record?->questions_count > 0 ? 'primary' : 'gray'),
                        ])
                        ->deleteAction(fn (Action $action): Action => $action
                            ->requiresConfirmation()
                            ->modalHidden(fn (array $arguments, Repeater $component): bool => self::usageCount($arguments, $component) === 0)
                            ->modalHeading('Hapus kluster ini?')
                            ->modalDescription(fn (array $arguments, Repeater $component): string => self::usageCount($arguments, $component).' pertanyaan memakai kluster ini. Setelah disimpan, pertanyaan tersebut tidak lagi punya kluster dan tidak ikut dinilai di laporan.')
                            ->modalSubmitActionLabel('Ya, hapus')),
                ]),
            Section::make('Pengaturan lanjutan')
                ->description('Sudah diatur otomatis. Buka hanya bila perlu mengubah cara hitung atau teks di laporan.')
                ->icon('heroicon-o-adjustments-horizontal')
                ->columnSpanFull()
                ->collapsed()
                ->schema([
                    Fieldset::make('Cara hitung nilai')
                        ->columns(2)
                        ->schema([
                            TextInput::make('scale_max')
                                ->label('Nilai skala tertinggi')
                                ->numeric()
                                ->integer()
                                ->minValue(2)
                                ->maxValue(10)
                                ->default(5)
                                ->required()
                                ->helperText('Isi 4 untuk pilihan Sangat Tidak Setuju sampai Sangat Setuju.'),
                            Select::make('numbering')
                                ->label('Nomor pertanyaan di laporan')
                                ->options([
                                    SurveyClusterScheme::NUMBERING_ITEM => 'Mengikuti nomor butir (mis. 1, 2, 12)',
                                    SurveyClusterScheme::NUMBERING_SECTION => 'Mulai dari 1 di tiap bagian',
                                ])
                                ->default(SurveyClusterScheme::NUMBERING_ITEM)
                                ->required()
                                ->native(false),
                            KeyValue::make('settings.answer_weights')
                                ->label('Nilai tiap jawaban')
                                ->keyLabel('Jawaban')
                                ->valueLabel('Nilai')
                                ->addActionLabel('Tambah jawaban')
                                ->helperText('Bila kosong: Sangat Tidak Setuju = 1, Tidak Setuju = 2, Setuju = 3, Sangat Setuju = 4.')
                                ->columnSpanFull(),
                        ]),
                    Fieldset::make('Teks di laporan')
                        ->columns(2)
                        ->schema([
                            TextInput::make('settings.report.title')->label('Judul')->placeholder('Otomatis dari nama'),
                            TextInput::make('settings.report.overline')->label('Teks kecil di atas judul')->placeholder('Otomatis dari nama'),
                            Textarea::make('settings.report.subtitle')->label('Penjelasan di bawah judul')->placeholder('Otomatis')->rows(2)->columnSpanFull(),
                            TextInput::make('settings.report.cluster_metric')->label('Sebutan untuk nilai')->placeholder('Nilai kluster'),
                            TextInput::make('settings.report.cluster_formula')->label('Keterangan rumus')->placeholder('Otomatis'),
                            TextInput::make('settings.report.sheet')->label('Nama lembar rekap Excel')->placeholder('Otomatis dari nama'),
                            Textarea::make('description')->label('Catatan')->rows(2)->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    /**
     * Kuesioner yang masih dipakai, ditambah level data ini bila sudah nonaktif.
     *
     * @return array<int|string, string>
     */
    private static function levelOptions(?SurveyClusterScheme $record): array
    {
        return QuestionnaireLevel::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('is_active', true)
                ->when($record?->questionnaire_level_id, fn (Builder $inner, int $levelId): Builder => $inner->orWhere('id', $levelId)))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (QuestionnaireLevel $level): array => [$level->id => $level->shortName()])
            ->all() + [self::ALL_LEVELS => 'Semua kuesioner'];
    }

    private static function levelId(mixed $state): ?int
    {
        return is_numeric($state) ? (int) $state : null;
    }

    /**
     * Nama ikut berubah hanya selama masih kosong atau sama dengan saran sebelumnya.
     */
    private static function refreshSuggestedName(Get $get, Set $set, mixed $oldLevel, mixed $oldAudience): void
    {
        $name = trim((string) $get('name'));

        if ($name !== '' && $name !== self::suggestedName($oldLevel, $oldAudience)) {
            return;
        }

        $suggestion = self::suggestedName($get('questionnaire_level_id'), $get('audience'));
        if ($suggestion !== null) {
            $set('name', $suggestion);
        }
    }

    private static function suggestedName(mixed $level, mixed $audience): ?string
    {
        if (blank($level) || ! is_string($audience)) {
            return null;
        }

        return SurveyClusterScheme::suggestedName(QuestionnaireLevel::query()->find(self::levelId($level)), $audience);
    }

    private static function duplicateNotice(Get $get, ?SurveyClusterScheme $record): ?string
    {
        if (blank($get('questionnaire_level_id')) || blank($get('audience'))) {
            return null;
        }

        $existingName = SurveyClusterScheme::query()
            ->active()
            ->forAudience((string) $get('audience'))
            ->where('questionnaire_level_id', self::levelId($get('questionnaire_level_id')))
            ->when($record, fn (Builder $query): Builder => $query->whereKeyNot($record->getKey()))
            ->value('name');

        return $existingName === null
            ? null
            : "Pilihan ini sudah punya \"{$existingName}\". Sebaiknya ubah yang sudah ada agar laporan tidak membingungkan.";
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private static function usageCount(array $arguments, Repeater $component): int
    {
        return (int) $component->getCachedExistingRecords()->get($arguments['item'] ?? '')?->questions_count;
    }
}
