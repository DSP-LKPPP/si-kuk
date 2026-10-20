<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyQuestions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveyQuestionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('section.title')->label('Bagian')->searchable()->sortable(),
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('type')->label('Tipe')->searchable()->sortable(),
                TextColumn::make('label')->label('Pertanyaan')->searchable()->sortable(),
                TextColumn::make('help_text')->label('Bantuan')->searchable()->sortable(),
                TextColumn::make('is_required')->label('Wajib')->searchable()->sortable()->badge(),
                TextColumn::make('is_active')->label('Aktif')->searchable()->sortable()->badge(),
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
