<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyOptions\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveyOptionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('question.label')->label('Pertanyaan')->searchable()->sortable(),
                TextColumn::make('value')->label('Nilai')->searchable()->sortable(),
                TextColumn::make('label')->label('Label')->searchable()->sortable(),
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
