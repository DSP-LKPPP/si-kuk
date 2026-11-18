<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Pages;

use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
use App\Models\SurveyImportBatch;
use App\Services\SurveyResultImportService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListSurveyImportBatches extends ListRecords
{
    protected static string $resource = SurveyImportBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('organize_legacy_files')
                ->label('Rapikan Arsip & Nama File Excel')
                ->icon('heroicon-o-folder-arrow-down')
                ->color('gray')
                ->action(function (): void {
                    $organizedCount = 0;
                    foreach (SurveyImportBatch::query()->get() as $batch) {
                        $path = (string) ($batch->path ?? '');
                        $orig = (string) ($batch->original_filename ?? '');
                        if ($path === '' && $orig === '') {
                            continue;
                        }

                        $options = is_array($batch->options) ? $batch->options : [];
                        $audience = (string) ($options['audience'] ?? 'peserta');
                        $contextName = (string) ($options['form_name'] ?? '');

                        $organized = SurveyResultImportService::organizeImportFileStorage(
                            $path,
                            (string) ($batch->disk ?: 'local'),
                            $audience,
                            $orig,
                            $contextName,
                        );

                        $options['original_client_filename'] = $organized['original_filename'];
                        $options['archived_filename'] = $organized['archived_filename'];
                        $options['archive_directory'] = $organized['archive_directory'];

                        $batch->update([
                            'original_filename' => $organized['original_filename'],
                            'path' => $organized['path'],
                            'options' => $options,
                        ]);
                        $organizedCount++;
                    }

                    Notification::make()
                        ->title('Arsip File Excel Berhasil Dirapikan')
                        ->body("{$organizedCount} riwayat file import telah distandarisasi ke dalam folder riwayat-import-excel/{Bulan}/{Tanggal}/{Responden}/.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
