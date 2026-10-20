<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Tables;

use App\Models\SurveyImportBatch;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveyImportBatchTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('Batch')->prefix('#')->sortable(),
                TextColumn::make('created_at')->label('Tanggal import')->dateTime('d M Y, H:i')->sortable(),
                TextColumn::make('uploader.name')->label('Diimpor oleh')->placeholder('Pengguna dihapus')->searchable(),
                TextColumn::make('original_filename')->label('Nama file')->searchable()->wrap(),
                TextColumn::make('options.form_name')->label('Form tujuan')->placeholder('—')->wrap(),
                TextColumn::make('options.audience')->label('Responden')->formatStateUsing(fn (?string $state): string => match ($state) {
                    'peserta' => 'Peserta', 'pengawas' => 'Pengawas', 'pelaksana' => 'Pelaksana', default => '—'
                }),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state): string => match ($state) {
                    'completed' => 'success', 'completed_with_errors' => 'warning', 'failed' => 'danger', 'processing' => 'info', 'queued', 'pending' => 'gray', default => 'gray'
                })->formatStateUsing(fn (string $state): string => match ($state) {
                    'queued' => 'Menunggu', 'processing' => 'Diproses', 'completed' => 'Berhasil', 'completed_with_errors' => 'Selesai dengan error', 'failed' => 'Gagal', 'pending' => 'Menunggu', default => str($state)->replace('_', ' ')->title()->toString()
                })->sortable(),
                TextColumn::make('processed_rows')->label('Progres')->state(fn (SurveyImportBatch $record): string => number_format((int) $record->processed_rows, 0, ',', '.').' / '.number_format((int) $record->total_rows, 0, ',', '.').' ('.(int) round(((int) $record->processed_rows / max(1, (int) $record->total_rows)) * 100).'%)'),
                TextColumn::make('success_rows')->label('Berhasil')->numeric()->sortable(),
                TextColumn::make('failed_rows')->label('Gagal')->numeric()->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray')->sortable(),
                TextColumn::make('error_summary')->label('Ringkasan error')->placeholder('—')->limit(70)->wrap(),
                TextColumn::make('finished_at')->label('Selesai')->dateTime('d M Y, H:i')->placeholder('Masih berjalan')->sortable(),
            ])
            ->recordActions([
                Action::make('logs')
                    ->label('Lihat log')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('gray')
                    ->visible(fn (SurveyImportBatch $record): bool => $record->failed_rows > 0)
                    ->modalHeading(fn (SurveyImportBatch $record): string => 'Log kegagalan · Batch #'.$record->id)
                    ->modalDescription(fn (SurveyImportBatch $record): string => $record->original_filename.' · '.$record->failed_rows.' baris gagal')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (SurveyImportBatch $record) => view('filament.resources.survey-import-batches.failed-rows', [
                        'rows' => $record->rows()->where('status', 'failed')->orderBy('row_number')->limit(100)->get(),
                    ])),
            ])
            ->defaultSort('id', 'desc')
            ->striped()
            ->paginated([10, 25, 50]);
    }
}
