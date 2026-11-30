<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Filament\Resources\AssessmentSessions\Forms\QuestionnaireRespondentSelect;
use App\Filament\Resources\AssessmentSessions\Tables\SessionRespondentTableRecords;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\AccountLinkingService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

abstract class SessionRespondentRelationManager extends RelationManager
{
    protected static string $relationship = 'sessionMembers';

    protected static string $respondentType;

    protected static string $respondentLabel;

    protected static ?string $recordTitleAttribute = 'full_name';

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
                ->maxLength(60),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(255),
            TextInput::make('attendance_status')
                ->label('Status Kehadiran')
                ->maxLength(30)
                ->placeholder('Contoh: terdaftar, hadir, tidak hadir'),
        ]);
    }

    public function table(Table $table): Table
    {
        $role = static::$respondentType;

        return $table
            ->heading('Daftar '.static::$respondentLabel.' & Respons Kuesioner')
            ->description('Daftar ini menggabungkan anggota yang tersinkron atau ditambahkan manual dengan status dan respons kuesioner sesi ini.')
            ->records(fn (
                int $page,
                int $recordsPerPage,
                ?string $search,
                ?string $sortColumn,
                ?string $sortDirection,
            ) => SessionRespondentTableRecords::paginate(
                $this->getOwnerRecord(),
                $role,
                $page,
                $recordsPerPage,
                $search,
                $sortColumn,
                $sortDirection,
                $this->getTablePaginationPageName(),
            ))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->placeholder('Tanpa nama'),
                TextColumn::make('identity_number')
                    ->label('NIK / NIP')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('account_name')
                    ->label('Akun')
                    ->badge()
                    ->color(fn (?string $state): string => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn (?string $state): string => $state ? 'Terhubung' : 'Tanpa akun'),
                TextColumn::make('roster_status')
                    ->label('Status Daftar')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Terdaftar' ? 'success' : 'gray'),
                TextColumn::make('questionnaire_status')
                    ->label('Status Kuesioner')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Selesai' => 'success',
                        'Draft' => 'warning',
                        'Dibatalkan' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('response_count')
                    ->label('Jumlah Respons')
                    ->sortable()
                    ->formatStateUsing(fn (int $state): string => $state.' respons'),
                TextColumn::make('submitted_at')
                    ->label('Respons Terakhir')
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
            ->headerActions([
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
                Action::make('sync_accounts')
                    ->label('Sinkronkan Akun')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Sinkronkan Akun Pengisi Kuesioner')
                    ->modalDescription('Sistem mencocokkan atau membuat akun dari respons kuesioner yang sudah ada pada sesi ini.')
                    ->action(function () use ($role): void {
                        $isParticipant = $role === 'peserta';
                        $stats = AccountLinkingService::syncAllLegacyData(
                            autoCreateStaffAccounts: ! $isParticipant,
                            autoCreateParticipantAccounts: $isParticipant,
                            actorId: auth()->id(),
                            onlySessionId: (int) $this->getOwnerRecord()->getKey(),
                        );

                        Notification::make()
                            ->title('Sinkronisasi akun selesai')
                            ->body("{$stats['linked_submissions']} respons dikaitkan · {$stats['created_users']} akun baru dibuat.")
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
                $this->linkAccountAction(),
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
                Action::make('edit_member')
                    ->label('Ubah data')
                    ->icon('heroicon-o-pencil-square')
                    ->schema([
                        TextInput::make('full_name')->label('Nama Lengkap')->required()->maxLength(255),
                        TextInput::make('identity_number')->label('NIK / NIP')->maxLength(60),
                        TextInput::make('email')->label('Email')->email()->maxLength(255),
                        TextInput::make('attendance_status')->label('Status Kehadiran')->maxLength(30),
                    ])
                    ->fillForm(fn (array $record): array => [
                        'full_name' => $record['full_name'],
                        'identity_number' => $record['identity_number'],
                        'email' => $record['email'],
                        'attendance_status' => $record['attendance_status'] ?? null,
                    ])
                    ->visible(fn (array $record): bool => $this->canManageMember($record, 'update'))
                    ->action(function (array $record, array $data): void {
                        $member = $this->memberForRecord($record);
                        Gate::authorize('update', $member);
                        $member->update($data);
                        $this->resetTable();
                    }),
                Action::make('delete_member')
                    ->label('Hapus dari daftar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (array $record): bool => $this->canManageMember($record, 'delete'))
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

    private function linkAccountAction(): Action
    {
        return Action::make('link_account')
            ->label(fn (array $record): string => $record['user_id'] ? 'Ubah Akun' : 'Kaitkan Akun')
            ->icon('heroicon-o-link')
            ->color(fn (array $record): string => $record['user_id'] ? 'gray' : 'warning')
            ->modalHeading(fn (array $record): string => 'Kaitkan Akun '.static::$respondentLabel.' · '.($record['full_name'] ?: 'Responden'))
            ->modalDescription('Hubungkan respons kuesioner ini ke akun pengguna yang sudah ada atau buat akun baru.')
            ->modalWidth('lg')
            ->fillForm(function (array $record): array {
                $submission = $this->latestSubmission($record);
                $matchingUser = AccountLinkingService::resolveMatchingUserForSubmission($submission);

                return [
                    'link_mode' => $submission->user_id || $matchingUser ? 'existing' : 'create',
                    'user_id' => $submission->user_id ?: $matchingUser?->id,
                    'name' => $submission->respondent_name ?: $submission->main_proctor_name ?: $submission->execution_label,
                    'email' => $submission->respondent_email ?: AccountLinkingService::generateUniquePlaceholderEmail(
                        (string) ($submission->respondent_name ?: static::$respondentLabel),
                        static::$respondentType,
                    ),
                    'identity_number' => $submission->identity_number,
                    'institution' => $submission->institution ?: $submission->execution_label,
                ];
            })
            ->schema([
                Select::make('link_mode')
                    ->label('Metode Pengaitan Akun')
                    ->options([
                        'existing' => 'Kaitkan ke akun pengguna yang sudah ada',
                        'create' => 'Buat akun baru otomatis',
                    ])
                    ->live()
                    ->native(false)
                    ->required(),
                Select::make('user_id')
                    ->label('Pilih Akun Pengguna')
                    ->options(fn (): array => User::query()
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (User $user): array => [$user->id => "{$user->name} ({$user->email})"])
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->visible(fn (Get $get): bool => $get('link_mode') === 'existing')
                    ->required(fn (Get $get): bool => $get('link_mode') === 'existing'),
                TextInput::make('name')
                    ->label('Nama Lengkap')
                    ->visible(fn (Get $get): bool => $get('link_mode') === 'create')
                    ->required(fn (Get $get): bool => $get('link_mode') === 'create'),
                TextInput::make('email')
                    ->label('Email Login')
                    ->email()
                    ->visible(fn (Get $get): bool => $get('link_mode') === 'create')
                    ->required(fn (Get $get): bool => $get('link_mode') === 'create'),
                TextInput::make('identity_number')
                    ->label('NIK / NIP')
                    ->visible(fn (Get $get): bool => $get('link_mode') === 'create'),
                TextInput::make('institution')
                    ->label('Instansi')
                    ->visible(fn (Get $get): bool => $get('link_mode') === 'create'),
                TextInput::make('password')
                    ->label('Password Awal')
                    ->password()
                    ->revealable()
                    ->default('password123')
                    ->visible(fn (Get $get): bool => $get('link_mode') === 'create'),
            ])
            ->action(function (array $record, array $data): void {
                $result = AccountLinkingService::createOrLinkUserFromSubmission(
                    $this->latestSubmission($record),
                    $data,
                    auth()->id(),
                );

                Notification::make()
                    ->title('Akun berhasil dikaitkan')
                    ->body("{$result['linked_submissions']} respons dikaitkan ke akun {$result['user']->name}.")
                    ->success()
                    ->send();

                $this->resetTable();
            })
            ->visible(fn (array $record): bool => filled($record['latest_submission_id']));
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
