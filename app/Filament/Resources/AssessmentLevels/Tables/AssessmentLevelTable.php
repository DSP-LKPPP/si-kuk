<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentLevels\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AssessmentLevelTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('assessmentType.name')->label('Jenis')->searchable()->sortable(),
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('sort_order')->label('Urutan')->searchable()->sortable(),
                TextColumn::make('is_active')->label('Aktif')->searchable()->sortable()->badge(),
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
