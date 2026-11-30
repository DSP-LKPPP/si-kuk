<?php

namespace App\Filament\Resources\SurveyFormActivityLogs\Tables;

use App\Models\SurveyFormActivityLog;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SurveyFormActivityLogTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i:s')
                    ->sortable(),
                TextColumn::make('survey_form_name')
                    ->label('Template')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('assessmentSession.name')
                    ->label('Sesi')
                    ->placeholder('Template master')
                    ->toggleable(),
                TextColumn::make('event')
                    ->label('Aktivitas')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::eventLabel($state)),
                TextColumn::make('actor_name')
                    ->label('Dilakukan oleh')
                    ->description(fn (SurveyFormActivityLog $record): ?string => $record->actor_role),
                TextColumn::make('version')
                    ->label('Versi')
                    ->formatStateUsing(fn (?int $state): string => $state ? '#'.$state : '—'),
                TextColumn::make('summary')
                    ->label('Ringkasan')
                    ->wrap()
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (SurveyFormActivityLog $record): string => $record->summary)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (SurveyFormActivityLog $record) => view(
                        'filament.resources.survey-forms.partials.activity-log-entry',
                        ['activityLog' => $record],
                    )),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50]);
    }

    private static function eventLabel(string $event): string
    {
        return match ($event) {
            'surveyform_created' => 'Template dibuat',
            'surveyform_updated' => 'Template diubah',
            'surveyform_deleted' => 'Template dihapus',
            'draft_saved' => 'Draf disimpan',
            'version_published' => 'Versi dipublikasikan',
            'surveyformversion_created' => 'Versi dibuat',
            'surveyformversion_updated' => 'Versi diubah',
            'surveyformversion_deleted' => 'Versi dihapus',
            'surveysection_created' => 'Bagian ditambahkan',
            'surveysection_updated' => 'Bagian diubah',
            'surveysection_deleted' => 'Bagian dihapus',
            'surveyquestion_created' => 'Pertanyaan ditambahkan',
            'surveyquestion_updated' => 'Pertanyaan diubah',
            'surveyquestion_deleted' => 'Pertanyaan dihapus',
            'surveyoption_created' => 'Pilihan ditambahkan',
            'surveyoption_updated' => 'Pilihan diubah',
            'surveyoption_deleted' => 'Pilihan dihapus',
            default => ucfirst(str_replace('_', ' ', $event)),
        };
    }
}
