<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Models\SurveySubmission;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PelaksanaRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Penyelenggara';

    protected static ?string $recordTitleAttribute = 'respondent_name';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Respons Penyelenggara')
            ->description('Jawaban dari Google Form / form KUK yang diisi oleh Penyelenggara.')
            ->modifyQueryUsing(fn ($query) => $query->where('respondent_type', 'pelaksana')->with(['formVersion.form', 'answers.question']))
            ->columns([
                TextColumn::make('respondent_name')->label('Nama')->searchable()->sortable()->weight('bold')->placeholder('Tanpa nama'),
                TextColumn::make('respondent_email')->label('Email')->searchable()->toggleable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (?string $state): string => match ($state) {
                    'submitted' => 'Selesai', 'draft' => 'Draft', 'voided' => 'Dibatalkan', default => ucfirst((string) $state),
                }),
                TextColumn::make('completion_percentage')->label('Kelengkapan')->suffix('%')->sortable(),
                TextColumn::make('submitted_at')->label('Dikirim')->dateTime('d M Y, H:i')->sortable()->placeholder('Belum dikirim'),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->recordActions([
                Action::make('view')
                    ->label('Lihat jawaban')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (SurveySubmission $record): string => 'Jawaban · '.($record->respondent_name ?: 'Responden tanpa nama'))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (SurveySubmission $record) => view('filament.resources.assessment-sessions.modals.submission-detail', ['submission' => $record])),
            ])
            ->headerActions([
                Action::make('import')
                    ->label('Import hasil lama')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->url(fn (): string => SurveySubmissionResource::getUrl('import', ['assessment_session_id' => $this->getOwnerRecord()->getKey(), 'audience' => 'pelaksana'])),
            ]);
    }
}
