<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\Tables\UserExamHistoryRecords;
use App\Models\AssessmentSession;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\RespondentType;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class ExamHistoryRelationManager extends RelationManager
{
    private const QUESTIONNAIRE_STATUSES = [
        'submitted' => 'Sudah mengisi',
        'draft' => 'Sedang mengisi',
        SurveySubmission::STATUS_AWAITING_EXAM => 'Menunggu data ujian',
        'not_submitted' => 'Belum mengisi',
        'voided' => 'Dibatalkan',
    ];

    protected static string $relationship = 'sessionMemberships';

    protected static ?string $title = 'Riwayat ujian';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-academic-cap';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $pageClass === ViewUser::class && Gate::allows('viewAny', AssessmentSession::class);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord instanceof User ? (string) UserExamHistoryRecords::count($ownerRecord) : null;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Riwayat ujian dan kuesioner')
            ->records(fn (int $page, int|string $recordsPerPage, array $filters): LengthAwarePaginator => UserExamHistoryRecords::paginate(
                $this->getOwnerRecord(), $page, $recordsPerPage, $filters, $this->getTablePaginationPageName(),
            ))
            ->columns([
                TextColumn::make('session_name')->label('Ujian')->weight('bold')->wrap()
                    ->description(fn (array $record): ?string => $record['scheme'] ?? $record['level'])
                    ->url(fn (array $record): ?string => $this->sessionUrl($record))
                    ->color(fn (array $record): ?string => $this->sessionUrl($record) !== null ? 'primary' : null),
                TextColumn::make('starts_at')->label('Tanggal')->date('d M Y')->description(fn (array $record): ?string => $record['time'])->placeholder('—'),
                TextColumn::make('role')->label('Sebagai')->badge()->color('gray')->formatStateUsing(fn (string $state): string => RespondentType::label($state)),
                TextColumn::make('exam_result')->label('Hasil ujian')->badge()
                    ->color(fn (string $state): string => self::resultColor($state))
                    ->formatStateUsing(fn (string $state): string => ucwords(strtolower($state)))
                    ->description(fn (array $record): ?string => $record['exam_score'] !== null ? 'Skor '.self::score($record) : null)
                    ->placeholder('—'),
                TextColumn::make('questionnaire_status')->label('Kuesioner')->badge()
                    ->color(fn (string $state): string => self::questionnaireColor($state))
                    ->formatStateUsing(fn (string $state): string => self::QUESTIONNAIRE_STATUSES[$state])
                    ->description(fn (array $record): ?string => $record['submitted_at']?->translatedFormat('d M Y, H:i')),
            ])
            ->filters([
                SelectFilter::make('role')->label('Sebagai')->options(RespondentType::LABELS),
                SelectFilter::make('questionnaire_status')->label('Kuesioner')->options(self::QUESTIONNAIRE_STATUSES),
            ])
            ->recordActions([
                Action::make('view_answers')->label('Lihat jawaban')->icon('heroicon-o-eye')
                    ->visible(fn (array $record): bool => $this->canViewAnswers($record))
                    ->modalHeading(fn (array $record): string => 'Jawaban · '.$record['session_name'])
                    ->modalWidth('4xl')
                    ->modalContent(fn (array $record): View => view('filament.resources.assessment-sessions.modals.submission-detail', [
                        'submission' => UserExamHistoryRecords::submissions($this->getOwnerRecord())->findOrFail($record['submission_id']),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('view_exam')->label('Detail ujian')->icon('heroicon-o-information-circle')->color('gray')
                    ->modalHeading(fn (array $record): string => $record['session_name'])
                    ->modalWidth('2xl')
                    ->schema(fn (array $record): array => [Grid::make(['default' => 1, 'sm' => 2])->schema(self::examEntries($record))])
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->recordAction(null)
            ->recordUrl(null)
            ->defaultPaginationPageOption(10)
            ->emptyStateIcon('heroicon-o-academic-cap')
            ->emptyStateHeading('Belum ada ujian')
            ->emptyStateDescription('Ujian muncul di sini setelah pengguna ini terdaftar di sebuah kegiatan.');
    }

    /**
     * @param  array<string, mixed>  $record
     * @return list<TextEntry>
     */
    private static function examEntries(array $record): array
    {
        $isParticipant = $record['role'] === RespondentType::PESERTA;

        return [
            self::entry('scheme', 'Skema ujian', $record['scheme']),
            self::entry('level', 'Level', $record['level']),
            self::entry('date', 'Tanggal', $record['starts_at']?->translatedFormat('l, d F Y')),
            self::entry('time', 'Jam', collect([$record['slot_name'], $record['time']])->filter()->implode(' · ')),
            self::entry('tuk', 'Jenis TUK', $record['tuk']),
            self::entry('location', 'Lokasi', $record['location']),
            self::entry('role', 'Sebagai', RespondentType::label($record['role'])),
            self::entry('attendance', 'Kehadiran', ucfirst((string) $record['attendance'])),
            ...($isParticipant ? [
                self::entry('exam_number', 'Nomor ujian', $record['exam_number']),
                self::entry('exam_score', 'Skor', $record['exam_score'] !== null ? self::score($record) : null),
                self::entry('exam_result', 'Hasil ujian', ucwords(strtolower((string) $record['exam_result'])))
                    ->badge()->color(self::resultColor((string) $record['exam_result']))
                    ->helperText($record['is_exam_result_published'] === false ? 'Belum dipublikasikan ke peserta.' : null),
                self::entry('certificate_number', 'Nomor sertifikat', $record['certificate_number']),
            ] : []),
            self::entry('questionnaire_status', 'Kuesioner', self::QUESTIONNAIRE_STATUSES[$record['questionnaire_status']])
                ->badge()->color(self::questionnaireColor($record['questionnaire_status'])),
            self::entry('submitted_at', 'Waktu mengisi', $record['submitted_at']?->translatedFormat('d F Y, H:i')),
        ];
    }

    private static function entry(string $name, string $label, ?string $state): TextEntry
    {
        return TextEntry::make($name)->label($label)->state(filled($state) ? $state : null)->placeholder('—');
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private static function score(array $record): string
    {
        return rtrim(rtrim(number_format((float) $record['exam_score'], 2, ',', '.'), '0'), ',');
    }

    private static function resultColor(string $result): string
    {
        return match ($result) {
            'LULUS' => 'success',
            'TIDAK LULUS' => 'danger',
            default => 'gray',
        };
    }

    private static function questionnaireColor(string $status): string
    {
        return match ($status) {
            'submitted' => 'success',
            'draft' => 'warning',
            'voided' => 'danger',
            default => 'gray',
        };
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function sessionUrl(array $record): ?string
    {
        return $record['session_id'] !== null && Gate::allows('view', new AssessmentSession)
            ? AssessmentSessionResource::getUrl('view', ['record' => $record['session_id']])
            : null;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function canViewAnswers(array $record): bool
    {
        return $record['submission_id'] !== null && Gate::allows('view', new SurveySubmission);
    }
}
