<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Tables;

use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Services\SurveyClusterAssigner;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class SurveyClusterSchemeTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Skema Kluster')
            ->description('Kluster laporan per jenis responden dan level. Template memilih skema, lalu tiap pertanyaan memilih kluster di editor template.')
            ->modifyQueryUsing(fn ($query) => $query->with('level')->withCount(['clusters', 'forms']))
            ->columns([
                TextColumn::make('name')
                    ->label('Skema')
                    ->searchable()
                    ->sortable()
                    ->description(fn (SurveyClusterScheme $record): string => $record->code),
                TextColumn::make('audience')
                    ->label('Diisi oleh')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => SurveyClusterScheme::AUDIENCES[$state] ?? $state),
                TextColumn::make('level.name')
                    ->label('Level')
                    ->placeholder('Semua level'),
                TextColumn::make('clusters_count')
                    ->label('Kluster')
                    ->sortable(),
                TextColumn::make('forms_count')
                    ->label('Template')
                    ->sortable(),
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
                Action::make('autoAssign')
                    ->label('Kelompokkan otomatis')
                    ->icon('heroicon-o-sparkles')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Kelompokkan pertanyaan secara otomatis')
                    ->modalDescription('Pertanyaan template yang memakai skema ini dan belum berkluster akan diberi kluster berdasarkan pertanyaan serupa yang sudah berkluster serta katalog skema. Kluster yang sudah dipilih tidak diubah.')
                    ->modalSubmitActionLabel('Kelompokkan')
                    ->visible(fn (SurveyClusterScheme $record): bool => Gate::allows('update', $record))
                    ->action(function (SurveyClusterScheme $record): void {
                        $assigner = app(SurveyClusterAssigner::class);
                        $assigned = SurveyForm::query()
                            ->where('survey_cluster_scheme_id', $record->id)
                            ->get()
                            ->sum(fn (SurveyForm $form): int => $assigner->assignForm($form));

                        Notification::make()
                            ->title("{$assigned} pertanyaan dikelompokkan")
                            ->body($assigned === 0 ? 'Tidak ada pertanyaan baru yang cocok dengan kluster pada skema ini.' : 'Periksa hasilnya di editor template sebelum mempublikasikan versi berikutnya.')
                            ->success()
                            ->send();
                    }),
                EditAction::make()->label('Ubah'),
            ]);
    }
}
