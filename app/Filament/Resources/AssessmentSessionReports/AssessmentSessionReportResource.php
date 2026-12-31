<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessionReports;

use App\Enums\Assessment\ExamScheme;
use App\Filament\Resources\AssessmentSessionReports\Pages\ListAssessmentSessionReports;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionReport;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Daftar BAP hanya untuk dibaca; isinya berasal dari PPSDM.
 */
class AssessmentSessionReportResource extends Resource
{
    protected static ?string $model = AssessmentSessionReport::class;

    protected static ?string $navigationLabel = 'Berita Acara (BAP)';

    protected static ?string $modelLabel = 'Berita Acara (BAP)';

    protected static ?string $pluralModelLabel = 'Berita Acara (BAP)';

    protected static string|\UnitEnum|null $navigationGroup = 'Ujian';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static ?int $navigationSort = 1;

    /** BAP dibuka dari Data Pelaksana Ujian, jadi tidak butuh menu sendiri. */
    protected static bool $shouldRegisterNavigation = false;

    public static function canViewAny(): bool
    {
        return AssessmentSessionResource::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * whereHas ikut menerapkan batas level pengelola yang ada di AssessmentSession.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('assessmentSession')->with([
            'assessmentSession' => fn (Relation $sessions): Relation => $sessions->withCount(['participantMembers as absent_from_exam_count' => fn (Builder $members): Builder => $members->absentFromExam()]),
            'assessmentSession.questionnaireLevel',
            'assessmentSession.report',
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('assessmentSession.name')
                    ->label('Pelaksana Uji')
                    ->searchable()
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (AssessmentSessionReport $record): ?string => $record->assessmentSession->examSchemeLabel()),
                TextColumn::make('assessmentSession.starts_at')
                    ->label('Tanggal Ujian')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('assessmentSession.registered_participants')
                    ->label('Terdaftar')
                    ->numeric()
                    ->placeholder('—'),
                TextColumn::make('attended')
                    ->label('Hadir')
                    ->state(fn (AssessmentSessionReport $record): ?string => AssessmentSessionReport::withRate($record->actualAttended(), $record->attendanceRate()))
                    ->description(fn (AssessmentSessionReport $record): ?string => $record->actualAttended() !== $record->attended ? "Di PPSDM: {$record->attended}" : null)
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('absent')
                    ->label('Tidak Hadir')
                    ->state(fn (AssessmentSessionReport $record): ?string => AssessmentSessionReport::withRate($record->absent(), $record->absenceRate()))
                    ->placeholder('—'),
                TextColumn::make('passed')
                    ->label('Lulus')
                    ->state(fn (AssessmentSessionReport $record): ?string => AssessmentSessionReport::withRate($record->passed, $record->passRate()))
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('failed')
                    ->label('Tidak Lulus')
                    ->state(fn (AssessmentSessionReport $record): ?string => AssessmentSessionReport::withRate($record->failed(), $record->failureRate()))
                    ->placeholder('—'),
                TextColumn::make('disqualified')->label('Terdiskualifikasi')->state(fn (AssessmentSessionReport $record): ?string => AssessmentSessionReport::withRate($record->disqualified, $record->disqualifiedRate()))->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('highest_score')->label('Nilai Tertinggi')->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('lowest_score')->label('Nilai Terendah')->state(fn (AssessmentSessionReport $record): ?int => $record->actualLowestScore())->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('proctor_names')->label('Pengawas')->searchable()->wrap()->placeholder('—')->toggleable(),
                TextColumn::make('location')->label('Lokasi Ujian')->searchable()->wrap()->placeholder('—')->toggleable(),
                TextColumn::make('notes')->label('Keterangan')->limit(80)->wrap()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('exam_date')
                    ->schema([
                        DatePicker::make('from')->label('Ujian dari tanggal')->native(false),
                        DatePicker::make('until')->label('Sampai tanggal')->native(false),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->whereHas('assessmentSession', fn (Builder $sessions): Builder => $sessions
                        ->when($data['from'] ?? null, fn (Builder $dates, string $from): Builder => $dates->whereDate('starts_at', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $dates, string $until): Builder => $dates->whereDate('starts_at', '<=', $until)))),
                SelectFilter::make('exam_scheme')
                    ->label('Skema Ujian')
                    ->options(ExamScheme::options())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $reports, string $scheme): Builder => $reports->whereRelation('assessmentSession', 'exam_scheme', $scheme),
                    )),
            ])
            ->recordAction('document')
            ->recordActions([
                self::documentAction(fn (AssessmentSessionReport $record): AssessmentSession => $record->assessmentSession),
                Action::make('open')
                    ->label('Lihat kegiatan')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(self::sessionUrl(...)),
            ])
            ->defaultSort('assessmentSession.starts_at', 'desc')
            ->emptyStateHeading('Belum ada BAP')
            ->emptyStateDescription('BAP masuk saat jadwal ditarik dari Metabase setelah Berita Acaranya diisi di PPSDM.');
    }

    /**
     * Pratinjau dokumen BAP; tombol cetak dan unduh ada di dalam dokumennya.
     *
     * @param  Closure(Model): AssessmentSession  $session
     */
    public static function documentAction(Closure $session): Action
    {
        return Action::make('document')
            ->label('Lihat BAP')
            ->icon('heroicon-o-document-text')
            ->authorize(fn (Model $record): bool => Gate::allows('view', $session($record)))
            ->disabled(fn (Model $record): bool => $session($record)->report === null)
            ->tooltip(fn (Model $record): ?string => $session($record)->report === null ? 'BAP belum ada di PPSDM' : null)
            ->modalHeading('Berita Acara')
            ->modalWidth(Width::FiveExtraLarge)
            ->modalContent(fn (Model $record): View => view('filament.resources.assessment-sessions.modals.report-document', [
                'url' => route('admin.assessment-sessions.report-document', $session($record)),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    private static function sessionUrl(AssessmentSessionReport $record): string
    {
        return AssessmentSessionResource::getUrl('view', ['record' => $record->assessment_session_id]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAssessmentSessionReports::route('/')];
    }
}
