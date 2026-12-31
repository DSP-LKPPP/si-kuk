<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Filament\Resources\AssessmentSessions\Forms\QuestionnaireRespondentSelect;
use App\Filament\Resources\AssessmentSessions\Schemas\AssessmentSessionForm;
use App\Filament\Resources\AssessmentSessions\Tables\SessionRespondentTableRecords;
use App\Filament\Resources\Users\UserResource;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\AssessmentSessionSlot;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\AccountLinkingService;
use App\Support\IdentityNumberDisplay;
use App\Support\RespondentType;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

abstract class SessionRespondentRelationManager extends RelationManager
{
    protected static string $relationship = 'sessionMembers';

    protected static string $respondentType;

    protected static string $respondentLabel;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function respondentType(): string
    {
        return static::$respondentType;
    }

    /**
     * Halaman detail pengguna, bila orang ini punya akun dan yang membuka boleh melihatnya.
     *
     * @param  array<string, mixed>  $record
     */
    private function accountUrl(array $record): ?string
    {
        if ($record['user_id'] === null || $record['account_name'] === null
            || ! Gate::allows('viewAny', User::class) || ! Gate::allows('view', User::class)) {
            return null;
        }

        return UserResource::getUrl('view', ['record' => $record['user_id']]);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        if (! $ownerRecord instanceof AssessmentSession) {
            return null;
        }

        return (string) SessionRespondentTableRecords::count($ownerRecord, static::$respondentType);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            QuestionnaireRespondentSelect::make(static::$respondentType),
            TextInput::make('full_name')
                ->label('Nama Lengkap')
                ->required()
                ->maxLength(255),
            TextInput::make('identity_number')
                ->label('NIK / NIP')
                ->maxLength(60)
                ->visible(fn (): bool => IdentityNumberDisplay::canViewFullValue()),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(255),
            TextInput::make('attendance_status')
                ->label('Status Kehadiran')
                ->maxLength(30)
                ->placeholder('Contoh: terdaftar, hadir, tidak hadir'),
            $this->slotSelect(),
        ]);
    }

    public function table(Table $table): Table
    {
        $role = static::$respondentType;

        return $table
            ->heading('Data '.static::$respondentLabel)
            ->description('Identitas, kehadiran, dan status pengisian kuesioner '.strtolower(static::$respondentLabel).'.')
            ->records(fn (
                int $page,
                int $recordsPerPage,
                ?string $search,
                ?string $sortColumn,
                ?string $sortDirection,
                array $filters,
            ) => SessionRespondentTableRecords::paginate(
                $this->getOwnerRecord(),
                $role,
                $page,
                $recordsPerPage,
                $search,
                $sortColumn,
                $sortDirection,
                $this->getTablePaginationPageName(),
                $filters,
            ))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->width('22rem')
                    ->limit(38)
                    ->tooltip(function (array $record): ?string {
                        $fullName = (string) ($record['full_name'] ?? '');
                        $identityNumber = IdentityNumberDisplay::forCurrentUser($record['identity_number'] ?? null);

                        if (mb_strlen($fullName) <= 38 && mb_strlen((string) $identityNumber) <= 22) {
                            return null;
                        }

                        return $fullName.($identityNumber !== null ? "\nNIK/NIP: ".$identityNumber : '');
                    })
                    ->description(function (array $record): ?string {
                        $identityNumber = IdentityNumberDisplay::forCurrentUser($record['identity_number'] ?? null);

                        return $identityNumber !== null
                            ? 'NIK/NIP: '.str($identityNumber)->limit(22)->toString()
                            : null;
                    })
                    ->url(fn (array $record): ?string => $this->accountUrl($record))
                    ->color(fn (array $record): ?string => $this->accountUrl($record) !== null ? 'primary' : null)
                    ->placeholder('Tanpa nama'),
                TextColumn::make('slot_name')
                    ->label('Sesi Ujian')
                    ->description(fn (array $record): ?string => $record['slot_time'])
                    ->placeholder('Belum ditentukan')
                    ->sortable()
                    ->visible(fn (): bool => $this->hasSlots()),
                TextColumn::make('exam_score')
                    ->label('Skor Ujian')
                    ->numeric(maxDecimalPlaces: 2)
                    ->sortable()
                    ->placeholder('—')
                    ->visible($role === RespondentType::PESERTA)
                    ->toggleable(),
                TextColumn::make('exam_result')
                    ->label('Hasil Ujian')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'LULUS' => 'success',
                        'TIDAK LULUS' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => ucwords(strtolower((string) $state)))
                    ->description(fn (array $record): ?string => $record['is_exam_result_published'] === false ? 'Belum dipublikasikan' : null)
                    ->placeholder('—')
                    ->visible($role === RespondentType::PESERTA)
                    ->toggleable(),
                TextColumn::make('exam_number')
                    ->label('No. Ujian')
                    ->placeholder('—')
                    ->visible($role === RespondentType::PESERTA)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('certificate_number')
                    ->label('No. Sertifikat')
                    ->placeholder('—')
                    ->visible($role === RespondentType::PESERTA)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('attendance')
                    ->label('Kehadiran')
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        blank($state) => 'gray',
                        $state === AssessmentSessionMember::MISSED_EXAM => 'danger',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? ucfirst($state) : '—')
                    ->description(fn (array $record): ?string => match (true) {
                        $record['missed_exam'] && $record['attendance'] !== AssessmentSessionMember::MISSED_EXAM => 'Skor ujian kosong',
                        blank($record['attendance_status']) && filled($record['attendance']) => 'Dari hasil ujian',
                        default => null,
                    })
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('account_name')
                    ->label('Akun')
                    ->badge()
                    ->color(fn (?string $state): string => $state ? 'success' : 'gray')
                    ->placeholder('Belum ada akun')
                    ->toggleable(isToggledHiddenByDefault: ! in_array($role, RespondentType::ASSIGNED_STAFF, true)),
                TextColumn::make('questionnaire_status')
                    ->label('Status Kuesioner')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'submitted' => 'success',
                        'draft' => 'warning',
                        'voided' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'submitted' => 'Sudah mengisi',
                        'draft' => 'Sedang mengisi',
                        'voided' => 'Dibatalkan',
                        default => 'Belum mengisi',
                    })
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->label('Waktu Pengisian')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('institution')
                    ->label('Instansi')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('location')
                    ->label('Lokasi')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->deferColumnManager(false)
            ->filters([
                SelectFilter::make('exam_result')
                    ->label('Hasil Ujian')
                    ->options(['LULUS' => 'Lulus', 'TIDAK LULUS' => 'Tidak lulus'])
                    ->visible($role === RespondentType::PESERTA),
                SelectFilter::make('slot_id')
                    ->label('Sesi Ujian')
                    ->options(fn (): array => $this->slotOptions())
                    ->visible(fn (): bool => $this->hasSlots()),
                SelectFilter::make('questionnaire_status')
                    ->label('Status Kuesioner')
                    ->options([
                        'submitted' => 'Sudah mengisi',
                        'draft' => 'Sedang mengisi',
                        'not_submitted' => 'Belum mengisi',
                        'voided' => 'Dibatalkan',
                    ]),
                SelectFilter::make('attendance_status')
                    ->label('Kehadiran')
                    ->options(fn (): array => $this->getOwnerRecord()
                        ->sessionMembers()
                        ->where('role', $role)
                        ->get()
                        ->map(fn (AssessmentSessionMember $member): ?string => $member->attendance())
                        ->filter()
                        ->unique()
                        ->sort()
                        ->mapWithKeys(fn (string $status): array => [$status => ucfirst($status)])
                        ->all()),
            ], layout: FiltersLayout::Dropdown)
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->headerActions([
                Action::make('table_guide')
                    ->label('Panduan')
                    ->icon('heroicon-o-information-circle')
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Lihat panduan tabel')
                    ->modalHeading('Panduan Data Responden')
                    ->modalDescription('Tabel menggabungkan data daftar peserta dengan pengisi kuesioner. NIK/NIP disamarkan dan hanya dapat dilihat lengkap oleh Super Admin. Gunakan Filter untuk menyaring status kuesioner atau kehadiran, dan Pilih kolom untuk menampilkan atau menyembunyikan kolom opsional; perubahan kolom langsung diterapkan.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn () => null),
                CreateAction::make()
                    ->label('Tambah '.static::$respondentLabel)
                    ->icon('heroicon-o-user-plus')
                    ->mutateDataUsing(function (array $data) use ($role): array {
                        $data = QuestionnaireRespondentSelect::applyToMemberData($data, $role);
                        QuestionnaireRespondentSelect::ensureNotAlreadyRostered(
                            $data,
                            $role,
                            (int) $this->getOwnerRecord()->getKey(),
                        );

                        return [
                            ...$data,
                            'role' => $role,
                            'assigned_by' => auth()->id(),
                        ];
                    })
                    ->after(function (AssessmentSessionMember $record): void {
                        Notification::make()
                            ->title(static::$respondentLabel.' berhasil ditambahkan')
                            ->body($record->full_name.' tercatat pada sesi ini. Data penambahan manual tersimpan lokal.')
                            ->success()
                            ->send();

                        $this->resetTable();
                    }),
            ])
            ->recordActions([
                Action::make('view_answers')
                    ->label('Lihat jawaban')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (array $record): string => 'Jawaban · '.($record['full_name'] ?: 'Responden'))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (array $record) => view('filament.resources.assessment-sessions.modals.submission-detail', [
                        'submission' => $this->latestSubmission($record),
                    ]))
                    ->visible(fn (array $record): bool => filled($record['latest_submission_id'])),
                Action::make('add_to_roster')
                    ->label('Tambahkan ke daftar')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->visible(fn (array $record): bool => blank($record['member_id'])
                        && filled($record['latest_submission_id'])
                        && Gate::allows('create', AssessmentSessionMember::class))
                    ->action(function (array $record) use ($role): void {
                        Gate::authorize('create', AssessmentSessionMember::class);
                        $submission = $this->latestSubmission($record);
                        $data = QuestionnaireRespondentSelect::applyToMemberData([
                            'respondent_submission_id' => $submission->getKey(),
                            'full_name' => $submission->respondent_name,
                            'identity_number' => $submission->identity_number,
                            'email' => $submission->respondent_email,
                        ], $role);
                        QuestionnaireRespondentSelect::ensureNotAlreadyRostered(
                            $data,
                            $role,
                            (int) $this->getOwnerRecord()->getKey(),
                        );

                        $this->getOwnerRecord()->sessionMembers()->create([
                            ...$data,
                            'role' => $role,
                            'assigned_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Berhasil ditambahkan ke daftar')
                            ->success()
                            ->send();

                        $this->resetTable();
                    }),
                Action::make('link_account')
                    ->label('Hubungkan akun')
                    ->icon('heroicon-o-link')
                    ->color('warning')
                    ->modalHeading(fn (array $record): string => 'Hubungkan akun · '.$record['full_name'])
                    ->modalDescription('Orang ini baru bisa mengisi kuesioner setelah punya akun. Pilih akun yang sudah ada, atau isi emailnya untuk membuat akun baru.')
                    ->modalSubmitActionLabel('Hubungkan')
                    ->schema([
                        Select::make('user_id')
                            ->label('Akun '.static::$respondentLabel)
                            ->options(fn (): array => AssessmentSessionForm::staffOptions($role))
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->requiredWithout('email'),
                        TextInput::make('email')
                            ->label('Email akun baru')
                            ->email()
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => blank($get('user_id')) && Gate::allows('create', User::class))
                            ->helperText('Pemilik akun masuk pertama kali lewat "Lupa password" atau Google.'),
                    ])
                    ->fillForm(fn (array $record): array => ['email' => $record['email']])
                    ->visible(fn (array $record): bool => in_array($role, RespondentType::ASSIGNED_STAFF, true)
                        && blank($record['user_id'])
                        && $this->canManageMember($record, 'update'))
                    ->action(function (Action $action, array $record, array $data): void {
                        $member = $this->memberForRecord($record);
                        Gate::authorize('update', $member);

                        try {
                            $user = filled($data['user_id'] ?? null)
                                ? AccountLinkingService::linkMemberToAccount($member, User::query()->findOrFail((int) $data['user_id']))
                                : AccountLinkingService::linkMemberToEmail($member, (string) $data['email'], auth()->id());
                        } catch (DomainException $exception) {
                            Notification::make()->danger()->title('Akun belum terhubung')->body($exception->getMessage())->send();
                            $action->halt();

                            return;
                        }

                        Notification::make()->success()->title('Terhubung ke akun '.$user->name)->send();
                        $this->resetTable();
                    }),
                Action::make('edit_member')
                    ->label('Ubah data')
                    ->icon('heroicon-o-pencil-square')
                    ->modalDescription(fn (array $record): ?string => $record['is_managed_by_metabase'] ? 'Identitasnya dari PPSDM, jadi hanya status kehadiran yang bisa diubah di sini.' : null)
                    ->schema(fn (array $record): array => $record['is_managed_by_metabase'] ? [
                        TextInput::make('attendance_status')->label('Status Kehadiran')->maxLength(30),
                    ] : [
                        TextInput::make('full_name')->label('Nama Lengkap')->required()->maxLength(255),
                        TextInput::make('identity_number')
                            ->label('NIK / NIP')
                            ->maxLength(60)
                            ->visible(fn (): bool => IdentityNumberDisplay::canViewFullValue()),
                        TextInput::make('email')->label('Email')->email()->maxLength(255),
                        TextInput::make('attendance_status')->label('Status Kehadiran')->maxLength(30),
                        $this->slotSelect(),
                    ])
                    ->fillForm(function (array $record): array {
                        $data = [
                            'full_name' => $record['full_name'],
                            'email' => $record['email'],
                            'attendance_status' => $record['attendance_status'] ?? null,
                            'assessment_session_slot_id' => $record['slot_id'],
                        ];

                        if (IdentityNumberDisplay::canViewFullValue()) {
                            $data['identity_number'] = $record['identity_number'];
                        }

                        return $data;
                    })
                    ->visible(fn (array $record): bool => $this->canManageMember($record, 'update'))
                    ->action(function (array $record, array $data): void {
                        $member = $this->memberForRecord($record);
                        Gate::authorize('update', $member);

                        if (! IdentityNumberDisplay::canViewFullValue()) {
                            unset($data['identity_number']);
                        }

                        $member->update($data);
                        $this->resetTable();
                    }),
                Action::make('delete_member')
                    ->label('Hapus dari daftar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (array $record): bool => ! $record['is_managed_by_metabase'] && $this->canManageMember($record, 'delete'))
                    ->action(function (array $record): void {
                        $member = $this->memberForRecord($record);
                        Gate::authorize('delete', $member);
                        $member->delete();
                        $this->resetTable();
                    }),
            ])
            ->defaultSort('full_name')
            ->paginationPageOptions([10, 25, 50, 100])
            ->recordAction(null)
            ->recordUrl(null);
    }

    /**
     * Hanya peserta yang terikat pada satu sesi; petugas bertugas untuk seluruh kegiatan.
     */
    private function hasSlots(): bool
    {
        return static::$respondentType === RespondentType::PESERTA && $this->slotOptions() !== [];
    }

    /**
     * @return array<int, string>
     */
    private function slotOptions(): array
    {
        return $this->getOwnerRecord()->slots
            ->mapWithKeys(static fn (AssessmentSessionSlot $slot): array => [$slot->id => $slot->label()])
            ->all();
    }

    private function slotSelect(): Select
    {
        return Select::make('assessment_session_slot_id')
            ->label('Sesi Ujian')
            ->options(fn (): array => $this->slotOptions())
            ->default(fn (): ?int => count($this->slotOptions()) === 1 ? array_key_first($this->slotOptions()) : null)
            ->native(false)
            ->required()
            ->helperText('Kuesioner peserta dibuka saat sesi ini dimulai.')
            ->visible(fn (): bool => $this->hasSlots());
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function latestSubmission(array $record): SurveySubmission
    {
        return SurveySubmission::query()
            ->whereKey((int) $record['latest_submission_id'])
            ->where('assessment_session_id', $this->getOwnerRecord()->getKey())
            ->where('respondent_type', static::$respondentType)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function memberForRecord(array $record): AssessmentSessionMember
    {
        return $this->getOwnerRecord()
            ->sessionMembers()
            ->where('role', static::$respondentType)
            ->whereKey((int) $record['member_id'])
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function canManageMember(array $record, string $ability): bool
    {
        if (blank($record['member_id'])) {
            return false;
        }

        $member = $this->getOwnerRecord()
            ->sessionMembers()
            ->where('role', static::$respondentType)
            ->find((int) $record['member_id']);

        return $member instanceof AssessmentSessionMember && Gate::allows($ability, $member);
    }
}
