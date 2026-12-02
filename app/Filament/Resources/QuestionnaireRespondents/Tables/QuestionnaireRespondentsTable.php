<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireRespondents\Tables;

use App\Filament\Resources\QuestionnaireRespondents\Pages\ListQuestionnaireRespondents;
use App\Models\SurveySubmission;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

class QuestionnaireRespondentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading(fn (ListQuestionnaireRespondents $livewire): string => $livewire->getContextualTableHeading())
            ->description(fn (ListQuestionnaireRespondents $livewire): string => $livewire->getContextualTableDescription())
            ->columns([
                TextColumn::make('respondent_name')
                    ->label('Nama Pengisi')
                    ->searchable(['respondent_name', 'respondent_email'])
                    ->sortable()
                    ->weight('bold')
                    ->width('22rem')
                    ->limit(40)
                    ->tooltip(fn (SurveySubmission $record): ?string => mb_strlen((string) $record->respondent_name) > 40
                        ? (string) $record->respondent_name
                        : null)
                    ->description(fn (SurveySubmission $record): ?string => $record->respondent_email ?: null)
                    ->placeholder('Tanpa nama'),
                TextColumn::make('sessions_count')
                    ->label('Jumlah Sesi')
                    ->badge()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('latest_submission_at')
                    ->label('Terakhir Mengisi')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->deferColumnManager(false)
            ->filters([
                Filter::make('latest_submission_date')
                    ->label('Tanggal Terakhir Mengisi')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal')
                            ->native(false),
                        DatePicker::make('until')
                            ->label('Sampai tanggal')
                            ->native(false)
                            ->afterOrEqual('from'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (filled($data['from'] ?? null)) {
                            $query->whereDate('respondent_summary.latest_submission_at', '>=', $data['from']);
                        }

                        if (filled($data['until'] ?? null)) {
                            $query->whereDate('respondent_summary.latest_submission_at', '<=', $data['until']);
                        }

                        return $query;
                    }),
            ], layout: FiltersLayout::Dropdown)
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->defaultSort('latest_submission_at', 'desc')
            ->headerActions([
                Action::make('table_guide')
                    ->label('Panduan')
                    ->icon('heroicon-o-information-circle')
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Lihat panduan tabel')
                    ->modalHeading('Panduan Pengisi Kuesioner')
                    ->modalDescription('Setiap baris mewakili satu responden unik. Email berada di bawah nama; Jumlah Sesi menghitung sesi ujian berbeda dan Terakhir Mengisi menunjukkan waktu respons terbaru. Tab memisahkan Peserta, Pengawas, dan Penyelenggara serta menampilkan jumlah responden. Gunakan Filter untuk memilih rentang tanggal waktu pengisian terakhir, atau Pilih kolom untuk menyembunyikan kolom opsional.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn () => null),
            ])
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
