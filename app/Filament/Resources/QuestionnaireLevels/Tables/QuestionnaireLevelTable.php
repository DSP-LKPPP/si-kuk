<?php

namespace App\Filament\Resources\QuestionnaireLevels\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QuestionnaireLevelTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->label('Level Kuesioner')->searchable()->sortable(), TextColumn::make('code')->label('Kode'), TextColumn::make('sort_order')->label('Urutan')->sortable(), TextColumn::make('is_active')->label('Status')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')])->defaultSort('sort_order')->recordActions([EditAction::make()]);
    }
}
