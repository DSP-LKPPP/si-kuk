<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AssessmentSessionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('assessmentLevel.name')->label('Level')->searchable()->sortable(),
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('status')->label('Status')->searchable()->sortable(),
                TextColumn::make('starts_at')->label('Mulai')->searchable()->sortable()->dateTime(),
                TextColumn::make('ends_at')->label('Selesai')->searchable()->sortable()->dateTime(),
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
