<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SurveyImportBatchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('uploaded_by')->label('Uploader')->relationship('uploader', 'name')->searchable()->preload(),
                TextInput::make('original_filename')->label('Nama File')->maxLength(255)->required(),
                TextInput::make('disk')->label('Disk')->maxLength(255)->required(),
                TextInput::make('path')->label('Path')->maxLength(255)->required(),
                TextInput::make('status')->label('Status')->maxLength(255)->required(),
                TextInput::make('total_rows')->label('Total Baris')->numeric(),
                TextInput::make('processed_rows')->label('Diproses')->numeric(),
                TextInput::make('success_rows')->label('Berhasil')->numeric(),
                TextInput::make('failed_rows')->label('Gagal')->numeric(),
                DateTimePicker::make('started_at')->label('Mulai'),
                DateTimePicker::make('finished_at')->label('Selesai'),
                Textarea::make('error_summary')->label('Ringkasan Error')->rows(3),
        ]);
    
    }
}
