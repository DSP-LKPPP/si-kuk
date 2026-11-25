<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireRespondents\Tables;

use App\Models\SurveySubmission;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

class QuestionnaireRespondentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('respondent_name')
                    ->label('Nama Pengisi')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->placeholder('Tanpa nama'),
                TextColumn::make('respondent_email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('sessions_count')
                    ->label('Jumlah Sesi')
                    ->badge()
                    ->sortable(),
                TextColumn::make('latest_submission_at')
                    ->label('Terakhir Mengisi')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->defaultSort('latest_submission_at', 'desc')
            ->recordActions([
                Action::make('history')
                    ->label('Lihat riwayat')
                    ->icon('heroicon-o-clock')
                    ->color('gray')
                    ->modalHeading(fn (SurveySubmission $record): string => 'Riwayat Kuesioner · '.($record->respondent_name ?: $record->respondent_email ?: 'Responden'))
                    ->modalWidth('2xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (SurveySubmission $record) => view('filament.resources.questionnaire-respondents.modals.respondent-history', [
                        'submissions' => self::historyQuery($record)
                            ->with(['assessmentSession', 'formVersion.form'])
                            ->orderByDesc('submitted_at')
                            ->orderByDesc('id')
                            ->get(),
                    ])),
            ]);
    }

    private static function historyQuery(SurveySubmission $record): Builder
    {
        $query = SurveySubmission::query()
            ->where('respondent_type', $record->respondent_type)
            ->whereIn('status', ['submitted', 'completed']);

        $identity = (string) $record->getAttribute('respondent_identity');

        return match ($record->getAttribute('respondent_identity_type')) {
            'user' => $query->where('user_id', (int) $identity),
            'identity' => $query->whereRaw('TRIM(identity_number) = ?', [$identity]),
            'email' => $query->whereRaw('LOWER(TRIM(respondent_email)) = ?', [$identity]),
            'name' => $query->whereRaw('LOWER(TRIM(respondent_name)) = ?', [$identity]),
            default => throw new LogicException('Unknown respondent identity type.'),
        };
    }
}
