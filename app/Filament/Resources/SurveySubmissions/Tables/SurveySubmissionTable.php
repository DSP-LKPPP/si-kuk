<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveySubmissionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('formVersion.version')->label('Versi Form')->searchable()->sortable(),
                TextColumn::make('assessmentSession.name')->label('Sesi')->searchable()->sortable(),
                TextColumn::make('accessLink.label')->label('Link Akses')->searchable()->sortable(),
                TextColumn::make('user.name')->label('User')->searchable()->sortable(),
                TextColumn::make('respondent_type')->label('Tipe Responden')->searchable()->sortable(),
                TextColumn::make('respondent_name')->label('Nama Responden')->searchable()->sortable(),
                TextColumn::make('respondent_email')->label('Email Responden')->searchable()->sortable(),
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
