<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExamSyncRequests;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\ExamSyncStatus;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\ExamSyncRequests\Pages\ManageExamSyncRequests;
use App\Models\AssessmentSession;
use App\Models\ExamSyncRequest;
use App\Models\QuestionnaireLevel;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\ExamSyncRequestService;
use App\Support\RespondentType;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ExamSyncRequestResource extends Resource
{
    private const MAX_SYNC_SECONDS = 120;

    protected static ?string $model = ExamSyncRequest::class;

    protected static ?string $navigationLabel = 'Pengajuan Sync';

    protected static ?string $modelLabel = 'Pengajuan Sync';

    protected static ?string $pluralModelLabel = 'Pengajuan Sync';

    protected static ?string $slug = 'exam-sync-requests';

    protected static string|\UnitEnum|null $navigationGroup = 'Metabase';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static ?int $navigationSort = 2;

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
        return self::canHandle();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $openCount = self::getEloquentQuery()->open()->count();

        return $openCount > 0 ? (string) $openCount : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum terhubung ke ujiannya';
    }

    /**
     * Pengelola hanya melihat pengajuan dari level kuesioner yang ia pegang.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $query = parent::getEloquentQuery()->with(['user', 'handler', 'assessmentSession']);

        if (! $user instanceof User || ! $user->isLevelScopedOperator()) {
            return $query;
        }

        $levelCodes = QuestionnaireLevel::query()->whereKey($user->allowedQuestionnaireLevelIds())->pluck('code');

        return $query->whereIn('exam_scheme', collect(ExamScheme::cases())
            ->filter(static fn (ExamScheme $scheme): bool => $levelCodes->contains($scheme->levelCode()))
            ->map(static fn (ExamScheme $scheme): string => $scheme->value)
            ->all());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Pengaju')->weight('bold')->searchable(['name', 'email'])
                    ->description(fn (ExamSyncRequest $record): ?string => $record->user?->email),
                TextColumn::make('identity_number')->label('NIK / NIP')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('organizer_name')->label('Ujian yang diketik')->searchable()->wrap()
                    ->description(fn (ExamSyncRequest $record): string => $record->exam_scheme->getLabel()),
                TextColumn::make('exam_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('respondent_type')->label('Sebagai')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state): string => RespondentType::label($state)),
                TextColumn::make('survey_submission_id')->label('Kuesioner')->badge()
                    ->state(fn (ExamSyncRequest $record): string => $record->survey_submission_id !== null ? 'Sudah diisi' : 'Belum diisi')
                    ->color(fn (string $state): string => $state === 'Sudah diisi' ? 'success' : 'gray'),
                TextColumn::make('status')->label('Status')->badge()
                    ->description(fn (ExamSyncRequest $record): ?string => match (true) {
                        $record->status === ExamSyncStatus::Completed => $record->assessmentSession?->name,
                        $record->status === ExamSyncStatus::NeedsReview && $record->assessment_session_id !== null => 'NIK/NIP cocok, email berbeda',
                        $record->status === ExamSyncStatus::NeedsReview => 'Pilih ujiannya',
                        $record->status === ExamSyncStatus::Rejected => $record->note,
                        default => match ($record->last_result) {
                            ExamSyncRequest::RESULT_UNREACHABLE => 'Metabase tidak menjawab',
                            ExamSyncRequest::RESULT_PARTIAL => 'Data baru sebagian',
                            ExamSyncRequest::RESULT_NOT_FOUND => 'Email tidak ditemukan',
                            default => null,
                        },
                    })
                    ->wrap(),
                TextColumn::make('last_attempted_at')->label('Terakhir dicoba')->since()->placeholder('Belum')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Diajukan')->dateTime('d M Y, H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('handler.name')->label('Ditangani oleh')->placeholder('Otomatis')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(ExamSyncStatus::class),
                SelectFilter::make('respondent_type')->label('Sebagai')->options(array_intersect_key(RespondentType::LABELS, array_flip(RespondentType::LEVEL_ONE))),
            ])
            ->recordActions([
                self::syncAction(),
                self::linkAction(),
                ActionGroup::make([self::answersAction(), self::rejectAction()]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateIcon('heroicon-o-inbox-arrow-down')
            ->emptyStateHeading('Belum ada pengajuan')
            ->emptyStateDescription('Pengajuan muncul saat peserta, pengawas, atau penyelenggara mengisi kuesioner sebelum data ujiannya masuk.');
    }

    private static function canHandle(): bool
    {
        return (bool) Auth::user()?->can('Update:AssessmentSession');
    }

    private static function syncAction(): Action
    {
        return Action::make('sync')->label('Coba sync')->icon('heroicon-o-arrow-path')
            ->authorize(fn (): bool => self::canHandle())
            ->visible(fn (ExamSyncRequest $record): bool => $record->status === ExamSyncStatus::Pending)
            ->action(function (ExamSyncRequest $record): void {
                set_time_limit(self::MAX_SYNC_SECONDS);
                $service = resolve(ExamSyncRequestService::class);
                $isMatched = $service->sync($record, Auth::id());
                // Data yang baru ditarik bisa sekaligus menyelesaikan pengajuan orang lain di tanggal yang sama.
                $othersCount = $service->matchPending();

                Notification::make()
                    ->title($isMatched ? 'Pengajuan terhubung' : 'Belum terhubung')
                    ->body(match (true) {
                        $isMatched => $record->assessmentSession?->name.($othersCount > 0 ? ". {$othersCount} pengajuan lain ikut terhubung." : ''),
                        $record->status === ExamSyncStatus::NeedsReview => 'Ada data yang mirip. Periksa, lalu pilih Hubungkan.',
                        $record->last_result === ExamSyncRequest::RESULT_UNREACHABLE => 'Metabase sedang tidak bisa diakses. Coba lagi beberapa saat lagi.',
                        $record->last_result === ExamSyncRequest::RESULT_PARTIAL => 'Data tanggal ini baru sebagian yang diambil. Tekan Coba sync sekali lagi.',
                        default => 'Data tanggal ini sudah diambil, tetapi emailnya tidak ada. Pakai Hubungkan bila Anda yakin ujiannya.',
                    })
                    ->status($isMatched ? 'success' : 'warning')
                    ->send();
            });
    }

    private static function linkAction(): Action
    {
        return Action::make('link')->label('Hubungkan')->icon('heroicon-o-link')->color('gray')
            ->authorize(fn (): bool => self::canHandle())
            ->visible(fn (ExamSyncRequest $record): bool => $record->status->isOpen())
            ->modalWidth(Width::Large)
            ->modalHeading(fn (ExamSyncRequest $record): string => "Hubungkan {$record->user?->name}")
            ->modalDescription(fn (ExamSyncRequest $record): string => 'Mengaku sebagai '.RespondentType::label($record->respondent_type)." dengan NIK/NIP {$record->identity_number}. NIK/NIP itu diketik sendiri, jadi pastikan orangnya benar. Setelah dihubungkan, jawabannya masuk laporan ujian ini.")
            ->modalSubmitActionLabel('Hubungkan')
            ->fillForm(fn (ExamSyncRequest $record): array => ['assessment_session_id' => $record->assessment_session_id])
            ->schema([
                Select::make('assessment_session_id')->label('Ujian')->required()->searchable()
                    ->placeholder('Cari nama penyelenggara')
                    ->options(fn (ExamSyncRequest $record): array => self::examOptions($record))
                    ->getSearchResultsUsing(fn (ExamSyncRequest $record, string $search): array => self::examOptions($record, $search))
                    ->getOptionLabelUsing(fn (int|string|null $value): ?string => ($session = AssessmentSession::query()->find($value)) !== null ? self::examLabel($session) : null)
                    ->helperText('Daftar awal berisi ujian pada tanggal yang diketik pengaju. Ketik nama untuk mencari tanggal lain.'),
            ])
            ->action(function (ExamSyncRequest $record, array $data, Action $action): void {
                try {
                    resolve(ExamSyncRequestService::class)->link($record, AssessmentSession::query()->findOrFail($data['assessment_session_id']), Auth::user());
                } catch (DomainException $exception) {
                    Notification::make()->danger()->title('Belum bisa dihubungkan')->body($exception->getMessage())->persistent()->send();
                    $action->halt();
                }

                Notification::make()->success()->title('Pengajuan terhubung')->send();
            });
    }

    private static function answersAction(): Action
    {
        return Action::make('answers')->label('Lihat jawaban')->icon('heroicon-o-eye')
            ->visible(fn (ExamSyncRequest $record): bool => $record->survey_submission_id !== null && Gate::allows('view', new SurveySubmission))
            ->modalHeading(fn (ExamSyncRequest $record): string => 'Jawaban · '.$record->organizer_name)
            ->modalWidth(Width::FourExtraLarge)
            // Batas level pengelola sudah diterapkan di getEloquentQuery(); jawaban yang belum terhubung tidak punya level.
            ->modalContent(fn (ExamSyncRequest $record): View => view('filament.resources.assessment-sessions.modals.submission-detail', [
                'submission' => SurveySubmission::query()->withoutGlobalScopes()->findOrFail($record->survey_submission_id),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    private static function rejectAction(): Action
    {
        return Action::make('reject')->label('Tolak')->icon('heroicon-o-x-circle')->color('danger')
            ->authorize(fn (): bool => self::canHandle())
            ->visible(fn (ExamSyncRequest $record): bool => $record->status->isOpen())
            ->modalWidth(Width::Large)
            ->modalDescription('Jawabannya tidak akan masuk laporan. Alasan ini dibaca pengaju.')
            ->modalSubmitActionLabel('Tolak pengajuan')
            ->schema([Textarea::make('reason')->label('Alasan')->required()->maxLength(500)])
            ->action(fn (ExamSyncRequest $record, array $data) => resolve(ExamSyncRequestService::class)->reject($record, $data['reason'], Auth::user()))
            ->successNotificationTitle('Pengajuan ditolak');
    }

    /**
     * @return array<int, string>
     */
    private static function examOptions(ExamSyncRequest $request, string $search = ''): array
    {
        $date = $request->exam_date->toDateString();

        return AssessmentSession::query()
            ->when($search === '', fn (Builder $sessions): Builder => $sessions->whereDate('starts_at', '<=', $date)->whereDate('ends_at', '>=', $date))
            ->when($search !== '', fn (Builder $sessions): Builder => $sessions->where('name', 'like', "%{$search}%"))
            ->when($request->assessment_session_id !== null && $search === '', fn (Builder $sessions): Builder => $sessions->orWhere('id', $request->assessment_session_id))
            ->latest('starts_at')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (AssessmentSession $session): array => [$session->id => self::examLabel($session)])
            ->all();
    }

    private static function examLabel(AssessmentSession $session): string
    {
        return collect([$session->name, $session->starts_at?->translatedFormat('d M Y'), $session->examSchemeLabel()])->filter()->implode(' · ');
    }

    public static function getPages(): array
    {
        return ['index' => ManageExamSyncRequests::route('/')];
    }
}
