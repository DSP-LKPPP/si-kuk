<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Tables;

use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
use App\Models\SurveyImportBatch;
use App\Services\SurveyResultImportService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SurveyImportBatchTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (SurveyImportBatch $record): string => SurveyImportBatchResource::getUrl('view', ['record' => $record->id]))
            ->columns([
                TextColumn::make('id')->label('Batch')->prefix('#')->weight('bold')->sortable(),
                TextColumn::make('created_at')->label('Tanggal import')->dateTime('d M Y, H:i')->sortable(),
                TextColumn::make('uploader.name')->label('Diimpor oleh')->placeholder('Pengguna dihapus')->searchable(),
                TextColumn::make('original_filename')
                    ->label('Nama File & Arsip Excel')
                    ->state(fn (SurveyImportBatch $record): string => SurveyResultImportService::formatBatchFileSummary($record)['display_name'])
                    ->description(fn (SurveyImportBatch $record): string => '📁 '.SurveyResultImportService::formatBatchFileSummary($record)['archive_directory'].' / '.SurveyResultImportService::formatBatchFileSummary($record)['archived_filename'])
                    ->searchable()
                    ->wrap()
                    ->weight('semibold'),
                TextColumn::make('options.form_name')->label('Form tujuan')->placeholder('—')->wrap(),
                TextColumn::make('options.audience')->label('Responden')->badge()->color('info')->formatStateUsing(fn (?string $state): string => match ($state) {
                    'peserta' => 'Peserta', 'pengawas' => 'Pengawas', 'pelaksana' => 'Pelaksana', default => '—'
                }),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state): string => match ($state) {
                    'completed' => 'success',
                    'completed_with_errors' => 'warning',
                    'failed' => 'danger',
                    'rolled_back' => 'gray',
                    'processing' => 'info',
                    'queued', 'pending' => 'gray',
                    default => 'gray',
                })->formatStateUsing(fn (string $state): string => match ($state) {
                    'queued' => 'Menunggu',
                    'processing' => 'Diproses',
                    'completed' => '✓ Berhasil',
                    'completed_with_errors' => '⚠️ Selesai (Ada Error)',
                    'failed' => '✕ Gagal',
                    'rolled_back' => '↩ Ditarik (Undo)',
                    'pending' => 'Menunggu',
                    default => str($state)->replace('_', ' ')->title()->toString(),
                })->sortable(),
                TextColumn::make('processed_rows')->label('Progres')->state(fn (SurveyImportBatch $record): string => number_format((int) $record->processed_rows, 0, ',', '.').' / '.number_format((int) $record->total_rows, 0, ',', '.').' ('.(int) round(((int) $record->processed_rows / max(1, (int) $record->total_rows)) * 100).'%)'),
                TextColumn::make('success_rows')->label('Berhasil')->numeric()->color(fn ($state): string => (int) $state > 0 ? 'success' : 'gray')->weight('bold')->sortable(),
                TextColumn::make('failed_rows')->label('Gagal')->numeric()->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray')->weight('bold')->sortable(),
                TextColumn::make('error_summary')->label('Ringkasan / Catatan')->placeholder('—')->limit(70)->wrap(),
                TextColumn::make('finished_at')->label('Selesai')->dateTime('d M Y, H:i')->placeholder('Masih berjalan')->sortable(),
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
            ])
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
}
