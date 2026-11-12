<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Models\SurveySubmissionIssue;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class IssuesRelationManager extends RelationManager
{
    protected static string $relationship = 'issues';

    protected static ?string $title = 'Kendala & Penanganan';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-exclamation-triangle';

    protected static ?string $recordTitleAttribute = 'issue_description';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->issues()->where('has_issue', true)->count();

        return (string) $count;
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->issues()->where('has_issue', true)->exists() ? 'danger' : 'gray';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Daftar Kendala & Penanganan Ujian')
            ->description('Data kendala yang dipisahkan secara terstruktur dari kuesioner (apakah ada kendala, siapa pengawas yang menangani, dan detail kendalanya).')
            ->modifyQueryUsing(fn ($query) => $query->with(['submission.formVersion.form', 'submission.formVersion.sections.questions.options', 'submission.answers.question.section', 'submission.answers.options', 'submission.assessmentSession']))
            ->columns([
                TextColumn::make('respondent_type')
                    ->label('Peran Pelapor')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'peserta' => 'primary',
                        'pengawas' => 'warning',
                        'pelaksana' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'pelaksana' => 'Penyelenggara',
                        default => ucfirst((string) $state),
                    })
                    ->sortable(),
                TextColumn::make('submission.respondent_name')
                    ->label('Nama Pelapor')
                    ->searchable()
                    ->weight('bold')
                    ->placeholder('Tanpa nama'),
                TextColumn::make('has_issue')
                    ->label('Ada Kendala?')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Ya' : 'Tidak'),
                TextColumn::make('issue_handler_name')
                    ->label('Pengawas Penanganan Kendala')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                TextColumn::make('issue_description')
                    ->label('Detail Kendala yang Dialami')
                    ->searchable()
                    ->wrap()
                    ->placeholder('—'),
                TextColumn::make('reported_at')
                    ->label('Waktu Dilaporkan')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('respondent_type')
                    ->label('Peran Pelapor')
                    ->options([
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'pelaksana' => 'Penyelenggara',
                    ]),
            ])
            ->defaultSort('reported_at', 'desc')
            ->recordActions([
                Action::make('view_submission')
                    ->label('Lihat Kuesioner')
                    ->icon('heroicon-o-eye')
                    ->visible(fn (SurveySubmissionIssue $record): bool => $record->submission !== null)
                    ->modalHeading(fn (SurveySubmissionIssue $record): string => 'Jawaban · '.($record->submission?->respondent_name ?: 'Responden'))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (SurveySubmissionIssue $record) => view('filament.resources.assessment-sessions.modals.submission-detail', [
                        'submission' => $record->submission->loadMissing(['formVersion.form', 'formVersion.sections.questions.options', 'answers.question.section', 'answers.options', 'assessmentSession', 'issue']),
                    ])),
            ])
            ->headerActions([]);
    }
}
