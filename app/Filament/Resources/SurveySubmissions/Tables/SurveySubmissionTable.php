<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveySubmissionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('formVersion.form.name')->label('Form')->searchable()->sortable(),
                TextColumn::make('formVersion.version')->label('Versi')->sortable(),
                TextColumn::make('assessmentSession.name')->label('Sesi')->searchable()->sortable(),
                TextColumn::make('accessLink.label')->label('Link Akses')->searchable()->sortable(),
                TextColumn::make('user.name')->label('User')->searchable()->sortable(),
                TextColumn::make('respondent_type')->label('Tipe Responden')->searchable()->sortable(),
                TextColumn::make('respondent_name')->label('Nama Responden')->searchable()->sortable(),
                TextColumn::make('respondent_email')->label('Email Responden')->searchable()->sortable(),
                TextColumn::make('submitted_at')->label('Dikirim')->dateTime('d M Y, H:i')->sortable(),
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
