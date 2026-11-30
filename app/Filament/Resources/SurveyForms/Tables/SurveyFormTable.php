<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Tables;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\SurveyForm;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SurveyFormTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (SurveyForm $record): string => SurveyFormResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama form')
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen((string) $column->getState()) > 40 ? (string) $column->getState() : null)
                    ->description(fn (SurveyForm $record): ?string => filled($record->description) ? str($record->description)->limit(72)->toString() : null),
                TextColumn::make('assessmentSession.name')
                    ->label('Program')
                    ->placeholder('Template master')
                    ->searchable()
                    ->sortable()
                    ->limit(32)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen((string) $column->getState()) > 32 ? (string) $column->getState() : null)
                    ->toggleable(),
                TextColumn::make('audience')
                    ->label('Diisi oleh')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'pelaksana' => 'Penyelenggara',

                        default => ucfirst((string) $state),
                    })
                    ->badge()
                    ->toggleable(),
                TextColumn::make('latest_version_status')
                    ->label('Versi & Status Publikasi')
                    ->state(function (SurveyForm $record): string {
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
                    ->description(function (SurveyForm $record): ?string {
                        $latest = $record->versions()->orderByDesc('version')->first();
                        if (! $latest) {
                            return null;
                        }

                        if ($latest->status === 'draft') {
                            $published = $record->versions()->where('status', 'published')->orderByDesc('version')->first();

                            return $published
                                ? str("Versi #{$published->version} masih tayang aktif · Draf #{$latest->version} menunggu publikasi")->limit(58)->toString()
                                : 'Draf belum pernah dipublikasikan';
                        }

                        return filled($latest->change_summary) ? str($latest->change_summary)->limit(58)->toString() : null;
                    })
                    ->limit(34)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen((string) $column->getState()) > 34 ? (string) $column->getState() : null)
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'Dipublikasikan') && ! str_contains($state, 'Belum') => 'success',
                        str_contains($state, 'Draf') => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('audience')
                    ->label('Pengisi')
                    ->options([
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'pelaksana' => 'Penyelenggara',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Akses responden')
                    ->placeholder('Semua status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
                SelectFilter::make('assessment_session_id')
                    ->label('Program')
                    ->relationship('assessmentSession', 'name')
                    ->searchable(),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                EditAction::make()->label('Ubah'),
            ]);
    }
}
