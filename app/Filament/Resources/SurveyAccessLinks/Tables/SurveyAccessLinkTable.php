<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyAccessLinks\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveyAccessLinkTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('formVersion.version')->label('Versi Form')->searchable()->sortable(),
                TextColumn::make('assessmentSession.name')->label('Program')->searchable()->sortable(),
                TextColumn::make('respondent_type')->label('Tipe Responden')->searchable()->sortable(),
                TextColumn::make('label')->label('Label')->searchable()->sortable(),
                TextColumn::make('token_prefix')->label('Prefix Token')->searchable()->sortable(),
                TextColumn::make('is_active')->label('Aktif')->searchable()->sortable()->badge(),
                TextColumn::make('requires_login')->label('Login')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Wajib' : 'Opsional'),
                TextColumn::make('expires_at')->label('Kadaluarsa')->searchable()->sortable()->dateTime(),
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
