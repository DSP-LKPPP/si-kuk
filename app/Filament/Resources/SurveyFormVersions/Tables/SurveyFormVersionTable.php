<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyFormVersions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveyFormVersionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('form.name')->label('Template Kuesioner')->searchable()->sortable(),
                TextColumn::make('version')->label('Versi')->searchable()->sortable(),
                TextColumn::make('status')->label('Status')->searchable()->sortable(),
                TextColumn::make('published_at')->label('Dipublikasikan')->searchable()->sortable()->dateTime(),
                TextColumn::make('publisher.name')->label('Dipublikasikan Oleh')->searchable()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);

    }
}
