<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveyFormTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama form')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record): ?string => $record->description),
                TextColumn::make('assessmentSession.name')
                    ->label('Program')
                    ->placeholder('Belum ditautkan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('assessmentType.name')
                    ->label('Jenis uji')
                    ->placeholder('Belum ditentukan')
                    ->sortable(),
                TextColumn::make('audience')
                    ->label('Diisi oleh')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'penguji' => 'Asesor / Penguji',
                        'panitia' => 'Panitia',
                        default => ucfirst((string) $state),
                    })
                    ->badge(),
                TextColumn::make('latest_version_status')
                    ->label('Status versi terakhir')
                    ->state(fn ($record): string => (string) ($record->versions()->orderByDesc('version')->value('status') ?? 'Belum dibuat'))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'published' ? 'success' : 'gray'),
                TextColumn::make('updated_at')->label('Terakhir diubah')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                \Filament\Actions\EditAction::make()->label('Buka pembuat form'),
            ]);
    }
}
