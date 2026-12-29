<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Tables;

use App\Filament\Resources\SurveyClusterSchemes\Actions\AutoAssignClustersAction;
use App\Models\SurveyClusterScheme;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SurveyClusterSchemeTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Kluster Pertanyaan')
            ->description('Topik penilaian yang mengelompokkan pertanyaan di laporan. Klik baris untuk melihat isinya.')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['level', 'clusters'])
                ->withCount(['clusters', 'forms'])
                ->withQuestionProgress())
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (SurveyClusterScheme $record): string => $record->clusters_count.' kluster'),
                TextColumn::make('audience')
                    ->label('Diisi oleh')
                    ->badge()
                    ->formatStateUsing(fn (SurveyClusterScheme $record): string => $record->audienceLabel()),
                TextColumn::make('clusters.name')
                    ->label('Isi kluster')
                    ->badge()
                    ->color('gray')
                    ->wrap()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->placeholder('Belum ada kluster'),
                TextColumn::make('clustered_questions_count')
                    ->label('Pertanyaan')
                    ->state(fn (SurveyClusterScheme $record): string => match (true) {
                        $record->forms_count === 0 => 'Belum dipakai template',
                        default => $record->clustered_questions_count.' sudah masuk kluster',
                    })
                    ->color(fn (SurveyClusterScheme $record): ?string => $record->forms_count === 0 ? 'gray' : null)
                    ->description(fn (SurveyClusterScheme $record): ?string => $record->unclustered_questions_count > 0
                        ? $record->unclustered_questions_count.' di luar kluster'
                        : null),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('audience')
                    ->label('Diisi oleh')
                    ->options(SurveyClusterScheme::AUDIENCES),
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Semua status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->label('Lihat detail'),
                    EditAction::make()->label('Ubah'),
                    AutoAssignClustersAction::make(),
                ])->tooltip('Pilihan'),
            ])
            ->emptyStateIcon('heroicon-o-squares-2x2')
            ->emptyStateHeading('Belum ada kluster pertanyaan')
            ->emptyStateDescription('Tambahkan kluster agar pertanyaan di laporan dikelompokkan per topik.');
    }
}
