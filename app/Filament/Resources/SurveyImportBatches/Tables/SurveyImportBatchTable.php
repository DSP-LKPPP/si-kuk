<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveyImportBatchTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uploader.name')->label('Uploader')->searchable()->sortable(),
                TextColumn::make('original_filename')->label('Nama File')->searchable()->sortable(),
                TextColumn::make('disk')->label('Disk')->searchable()->sortable(),
                TextColumn::make('status')->label('Status')->searchable()->sortable(),
                TextColumn::make('total_rows')->label('Total Baris')->searchable()->sortable(),
                TextColumn::make('processed_rows')->label('Diproses')->searchable()->sortable(),
                TextColumn::make('success_rows')->label('Berhasil')->searchable()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                \Filament\Actions\EditAction::make(),
            ])
            ->toolbarActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    
    }
}
