<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Models\SurveySubmissionIssue;
use App\Support\IdentityNumberDisplay;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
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
            ->heading('Kendala & Penanganan')
            ->description('Rekap laporan kendala, identitas pelapor, dan penanggung jawab penanganannya.')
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
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('submission.respondent_name')
                    ->label('Nama')
                    ->searchable()
                    ->weight('bold')
                    ->width('22rem')
                    ->limit(38)
                    ->tooltip(function (SurveySubmissionIssue $record): ?string {
                        $name = (string) ($record->submission?->respondent_name ?? '');
                        $identityNumber = IdentityNumberDisplay::forCurrentUser($record->submission?->identity_number);

                        if (mb_strlen($name) <= 38 && mb_strlen((string) $identityNumber) <= 22) {
                            return null;
                        }

                        return $name.($identityNumber !== null ? "\nNIK/NIP: ".$identityNumber : '');
                    })
                    ->description(function (SurveySubmissionIssue $record): ?string {
                        $identityNumber = IdentityNumberDisplay::forCurrentUser($record->submission?->identity_number);

                        return $identityNumber !== null
                            ? 'NIK/NIP: '.str($identityNumber)->limit(22)->toString()
                            : null;
                    })
                    ->placeholder('Tanpa nama'),
                TextColumn::make('has_issue')
                    ->label('Ada Kendala?')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Ya' : 'Tidak'),
                TextColumn::make('issue_handler_name')
                    ->label('Ditangani Oleh')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('issue_description')
                    ->label('Detail Kendala yang Dialami')
                    ->searchable()
                    ->limit(80)
                    ->tooltip(fn (SurveySubmissionIssue $record): ?string => mb_strlen((string) $record->issue_description) > 80
                        ? (string) $record->issue_description
                        : null)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('reported_at')
                    ->label('Waktu Dilaporkan')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->deferColumnManager(false)
            ->filters([
                SelectFilter::make('respondent_type')
                    ->label('Peran Pelapor')
                    ->options([
                        'peserta' => 'Peserta',
                        'pengawas' => 'Pengawas',
                        'pelaksana' => 'Penyelenggara',
                    ]),
                SelectFilter::make('has_issue')
                    ->label('Status Kendala')
                    ->options([
                        '1' => 'Ada kendala',
                        '0' => 'Tidak ada kendala',
                    ]),
                SelectFilter::make('issue_handler_name')
                    ->label('Ditangani Oleh')
                    ->options(fn (): array => $this->getOwnerRecord()
                        ->issues()
                        ->whereNotNull('issue_handler_name')
                        ->where('issue_handler_name', '!=', '')
                        ->distinct()
                        ->orderBy('issue_handler_name')
                        ->pluck('issue_handler_name', 'issue_handler_name')
                        ->all()),
            ], layout: FiltersLayout::Dropdown)
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->defaultSort('reported_at', 'desc')
            ->headerActions([
                Action::make('table_guide')
                    ->label('Panduan')
                    ->icon('heroicon-o-information-circle')
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Lihat panduan tabel')
                    ->modalHeading('Panduan Kendala & Penanganan')
                    ->modalDescription('Tabel ini merangkum pelapor, status kendala, penanggung jawab, dan detail laporan. NIK/NIP disamarkan dan hanya dapat dilihat lengkap oleh Super Admin. Gunakan Filter untuk menyaring peran, status, atau penangan; gunakan Pilih kolom untuk mengatur kolom opsional. Perubahan kolom langsung diterapkan.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn () => null),
            ])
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
            ]);
    }
}
