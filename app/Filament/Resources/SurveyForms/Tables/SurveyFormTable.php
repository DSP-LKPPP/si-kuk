<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Tables;

use Filament\Actions\EditAction;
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
                    ->placeholder('Template master')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('audience')
                    ->label('Diisi oleh')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'pelaksana' => 'Penyelenggara',

                        default => ucfirst((string) $state),
                    })
                    ->badge(),
                TextColumn::make('latest_version_status')
                    ->label('Versi & Status Publikasi')
                    ->state(function ($record): string {
                        $latest = $record->versions()->orderByDesc('version')->first();
                        if (! $latest) {
                            return 'Belum dibuat';
                        }

                        $statusText = match ($latest->status) {
                            'published' => 'Dipublikasikan',
                            'draft' => 'Draf (Belum Dipublikasikan)',
                            'archived' => 'Diarsipkan',
                            default => ucfirst((string) $latest->status),
                        };

                        return "Versi #{$latest->version} · {$statusText}";
                    })
                    ->description(function ($record): ?string {
                        $latest = $record->versions()->orderByDesc('version')->first();
                        if (! $latest) {
                            return null;
                        }

                        if ($latest->status === 'draft') {
                            $published = $record->versions()->where('status', 'published')->orderByDesc('version')->first();

                            return $published
                                ? "Versi #{$published->version} masih tayang aktif · Draf #{$latest->version} menunggu publikasi"
                                : 'Draf belum pernah dipublikasikan';
                        }

                        return $latest->change_summary ?: null;
                    })
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'Dipublikasikan') && ! str_contains($state, 'Belum') => 'success',
                        str_contains($state, 'Draf') => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('updated_at')->label('Terakhir diubah')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                EditAction::make()->label('Buka Template Form'),
            ]);
    }
}
