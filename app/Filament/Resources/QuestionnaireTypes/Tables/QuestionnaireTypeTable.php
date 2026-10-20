<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireTypes\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QuestionnaireTypeTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->label('Jenis Kuesioner')->searchable()->sortable(), TextColumn::make('code')->label('Kode')->searchable(), TextColumn::make('is_active')->label('Status')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')])->recordActions([EditAction::make()]);
    }
}
