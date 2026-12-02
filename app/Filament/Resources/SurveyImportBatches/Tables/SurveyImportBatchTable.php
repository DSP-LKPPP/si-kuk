<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Tables;

use App\Filament\Resources\SurveyImportBatches\Pages\ListSurveyImportBatches;
use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyImportBatch;
use App\Services\SurveyResultImportService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SurveyImportBatchTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading(fn (ListSurveyImportBatches $livewire): string => $livewire->getContextualTableHeading())
            ->description(fn (ListSurveyImportBatches $livewire): string => $livewire->getContextualTableDescription())
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->addSelect([
                'questionnaire_type_name' => QuestionnaireType::query()
                    ->select('name')
                    ->whereRaw("questionnaire_types.id = JSON_EXTRACT(survey_import_batches.options, '$.questionnaire_type_id')"),
                'questionnaire_level_name' => QuestionnaireLevel::query()
                    ->select('name')
                    ->whereRaw("questionnaire_levels.id = JSON_EXTRACT(survey_import_batches.options, '$.questionnaire_level_id')"),
            ]))
            ->recordUrl(fn (SurveyImportBatch $record): string => SurveyImportBatchResource::getUrl('view', ['record' => $record->id]))
            ->columns([
                TextColumn::make('id')
                    ->label('Batch')
                    ->prefix('#')
                    ->weight('bold')
                    ->width('6rem')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Tanggal import')
                    ->dateTime('d M Y, H:i')
                    ->width('12rem')
                    ->sortable(),
                TextColumn::make('uploader.name')
                    ->label('Diimpor oleh')
                    ->placeholder('Pengguna dihapus')
                    ->searchable()
                    ->width('13rem')
                    ->limit(24)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('original_filename')
                    ->label('Nama File & Arsip Excel')
                    ->state(fn (SurveyImportBatch $record): string => SurveyResultImportService::formatBatchFileSummary($record)['display_name'])
                    ->description(fn (SurveyImportBatch $record): string => '📁 '.SurveyResultImportService::formatBatchFileSummary($record)['archive_directory'].' / '.SurveyResultImportService::formatBatchFileSummary($record)['archived_filename'])
                    ->searchable()
                    ->wrap()
                    ->weight('semibold')
                    ->width('20rem')
                    ->limit(34)
                    ->tooltip(fn (SurveyImportBatch $record): string => $record->original_filename)
                    ->toggleable(),
                TextColumn::make('options.form_name')
                    ->label('Form tujuan')
                    ->placeholder('—')
                    ->wrap()
                    ->width('18rem')
                    ->limit(32)
                    ->tooltip(fn (SurveyImportBatch $record): ?string => $record->options['form_name'] ?? null)
                    ->toggleable(),
                TextColumn::make('questionnaire_type_name')
                    ->label('Jenis Ujian')
                    ->badge()
                    ->color('primary')
                    ->placeholder('—')
                    ->width('16rem')
                    ->limit(28)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('questionnaire_level_name')
                    ->label('Level Ujian')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => self::shortLevelLabel($state ?? ''))
                    ->placeholder('—')
                    ->width('9rem')
                    ->toggleable(),
                TextColumn::make('options.audience')
                    ->label('Responden')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'pelaksana' => 'Pelaksana',
                        default => '—',
                    })
                    ->width('10rem')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'completed_with_errors' => 'warning',
                        'failed' => 'danger',
                        'rolled_back' => 'gray',
                        'processing' => 'info',
                        'queued', 'pending' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'queued' => 'Menunggu',
                        'processing' => 'Diproses',
                        'completed' => '✓ Berhasil',
                        'completed_with_errors' => '⚠️ Selesai (Ada Error)',
                        'failed' => '✕ Gagal',
                        'rolled_back' => '↩ Ditarik (Undo)',
                        'pending' => 'Menunggu',
                        default => str($state)->replace('_', ' ')->title()->toString(),
                    })
                    ->width('12rem')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('processed_rows')
                    ->label('Progres')
                    ->state(fn (SurveyImportBatch $record): string => number_format((int) $record->processed_rows, 0, ',', '.').' / '.number_format((int) $record->total_rows, 0, ',', '.').' ('.(int) round(((int) $record->processed_rows / max(1, (int) $record->total_rows)) * 100).'%)')
                    ->width('11rem')
                    ->toggleable(),
                TextColumn::make('success_rows')
                    ->label('Berhasil')
                    ->numeric()
                    ->color(fn ($state): string => (int) $state > 0 ? 'success' : 'gray')
                    ->weight('bold')
                    ->width('8rem')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('failed_rows')
                    ->label('Gagal')
                    ->numeric()
                    ->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray')
                    ->weight('bold')
                    ->width('8rem')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('error_summary')
                    ->label('Ringkasan / Catatan')
                    ->placeholder('—')
                    ->limit(70)
                    ->wrap()
                    ->width('20rem')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('finished_at')
                    ->label('Selesai')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Masih berjalan')
                    ->width('12rem')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Batch')
                    ->options([
                        'completed' => 'Berhasil',
                        'completed_with_errors' => 'Selesai dengan Error',
                        'failed' => 'Gagal',
                        'rolled_back' => 'Ditarik Kembali (Undo)',
                        'processing' => 'Sedang Diproses',
                        'queued' => 'Menunggu',
                    ]),
                SelectFilter::make('uploaded_by')
                    ->label('Diimpor oleh')
                    ->relationship('uploader', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('audience')
                    ->label('Responden')
                    ->options([
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'pelaksana' => 'Pelaksana',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('options->audience', $data['value'])
                        : $query),
                SelectFilter::make('questionnaire_type_id')
                    ->label('Jenis Ujian')
                    ->options(fn (): array => QuestionnaireType::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('options->questionnaire_type_id', $data['value'])
                        : $query),
                SelectFilter::make('questionnaire_level_id')
                    ->label('Level Ujian')
                    ->options(fn (): array => QuestionnaireLevel::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('options->questionnaire_level_id', $data['value'])
                        : $query),
                Filter::make('import_date')
                    ->label('Tanggal import')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal')
                            ->native(false),
                        DatePicker::make('until')
                            ->label('Sampai tanggal')
                            ->native(false)
                            ->afterOrEqual('from'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (filled($data['from'] ?? null)) {
                            $query->whereDate('created_at', '>=', $data['from']);
                        }

                        if (filled($data['until'] ?? null)) {
                            $query->whereDate('created_at', '<=', $data['until']);
                        }

                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (filled($data['from'] ?? null)) {
                            $indicators['from'] = Indicator::make(
                                'Mulai: '.Carbon::parse((string) $data['from'])->translatedFormat('d M Y'),
                            );
                        }

                        if (filled($data['until'] ?? null)) {
                            $indicators['until'] = Indicator::make(
                                'Sampai: '.Carbon::parse((string) $data['until'])->translatedFormat('d M Y'),
                            );
                        }

                        return $indicators;
                    }),
            ], layout: FiltersLayout::Dropdown)
            ->filtersFormWidth('md')
            ->filtersFormMaxHeight('min(60vh, 400px)')
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->toggleColumnsTriggerAction(fn (Action $action): Action => $action->iconButton()->tooltip('Pilih kolom'))
            ->recordActions([
                Action::make('view_detail')
                    ->label('Detail & Data Excel')
                    ->icon('heroicon-o-magnifying-glass-circle')
                    ->color('primary')
                    ->url(fn (SurveyImportBatch $record): string => SurveyImportBatchResource::getUrl('view', ['record' => $record->id])),

                Action::make('download_excel')
                    ->label('Unduh Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->visible(fn (SurveyImportBatch $record): bool => SurveyResultImportService::formatBatchFileSummary($record)['exists_on_disk'])
                    ->action(function (SurveyImportBatch $record): ?StreamedResponse {
                        $summary = SurveyResultImportService::formatBatchFileSummary($record);
                        if (! $summary['exists_on_disk']) {
                            return null;
                        }

                        return Storage::disk((string) ($record->disk ?: 'local'))->download($summary['full_path'], $summary['archived_filename']);
                    }),

                Action::make('undo_batch')
                    ->label(fn (SurveyImportBatch $record): string => in_array($record->status, ['queued', 'processing'], true) ? 'Batalkan' : 'Undo Import')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->visible(fn (SurveyImportBatch $record): bool => $record->status !== 'rolled_back' && ((int) $record->success_rows > 0 || in_array($record->status, ['queued', 'processing'], true)))
                    ->requiresConfirmation()
                    ->modalHeading(fn (SurveyImportBatch $record): string => 'Undo / Tarik Kembali Data Batch #'.$record->id.'?')
                    ->modalDescription('Seluruh data kuesioner, jawaban, kendala, serta sesi ujian kosong yang berasal dari batch ini akan ditarik kembali dari database, grafik laporan, dan kalender dasbor.')
                    ->modalSubmitActionLabel('Ya, Tarik Kembali Data')
                    ->action(function (SurveyImportBatch $record): void {
                        try {
                            $stats = SurveyResultImportService::rollbackBatch($record, auth()->id());

                            Notification::make()
                                ->title('Undo Batch #'.$record->id.' Berhasil')
                                ->body("{$stats['deleted_submissions']} kuesioner ditarik kembali · {$stats['deleted_sessions']} sesi kosong dihapus · {$stats['resynced_sessions']} sesi ujian diperbarui.")
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Gagal melakukan Undo Import')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->striped()
            ->paginated([10, 25, 50]);
    }

    private static function shortLevelLabel(string $label): string
    {
        return preg_match('/\blevel[-\s]?(\d+)\b/i', $label, $matches) === 1
            ? 'Level '.$matches[1]
            : $label;
    }
}
