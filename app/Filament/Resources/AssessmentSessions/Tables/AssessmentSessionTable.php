<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AssessmentSessionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Program')->searchable()->sortable()->weight('bold'),
                TextColumn::make('questionnaireType.name')->label('Jenis Kuesioner')->searchable()->toggleable(),
                TextColumn::make('questionnaireLevel.name')->label('Level')->badge()->toggleable(),
                TextColumn::make('delivery_mode')->label('Pelaksanaan')->badge()->formatStateUsing(fn (?string $state): string => $state === 'online' ? 'Online' : 'Ujian Daerah'),
                TextColumn::make('location')->label('Lokasi')->placeholder('Online')->toggleable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (?string $state): string => match ($state) {
                    'scheduled' => 'Terjadwal', 'open' => 'Dibuka', 'closed' => 'Ditutup', 'cancelled' => 'Dibatalkan', default => 'Draft',
                }),
                TextColumn::make('starts_at')->label('Mulai')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->defaultSort('starts_at', 'desc')
            ->recordActions([
                EditAction::make()->label('Buka'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
