<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\AccountLinkingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PesertaRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Peserta';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-users';

    protected static ?string $recordTitleAttribute = 'respondent_name';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->submissions()->where('respondent_type', 'peserta')->count();

        return (string) $count;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Respon Peserta')
            ->description('Jawaban kuesioner dan atribut profil terstruktur yang diisi oleh Peserta.')
            ->modifyQueryUsing(fn ($query) => $query->where('respondent_type', 'peserta')->with(['user', 'formVersion.form', 'formVersion.sections.questions.options', 'answers.question.section', 'answers.options', 'assessmentSession', 'issue']))
            ->columns([
                TextColumn::make('respondent_name')->label('Nama Peserta')->searchable()->sortable()->weight('bold')->placeholder('Tanpa nama'),
                TextColumn::make('user.name')
                    ->label('Akun Terkait')
                    ->badge()
                    ->color(fn (SurveySubmission $record): string => $record->user_id ? 'success' : 'gray')
                    ->formatStateUsing(fn (?string $state, SurveySubmission $record): string => $record->user_id ? '✓ '.($state ?: 'Terhubung') : 'Belum terkait')
                    ->placeholder('Belum terkait')
                    ->toggleable(),
                TextColumn::make('identity_number')->label('NIK / NIP')->searchable()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('respondent_email')->label('Email')->searchable()->sortable()->toggleable(),
                TextColumn::make('institution')->label('Asal Instansi')->searchable()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('execution_label')
                    ->label('Pelaksana / Data Pelaksanaan')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('assessment_date')->label('Tgl. Ujian')->date('d M Y')->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('main_proctor_name')->label('Pengawas Ujian')->searchable()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('has_issue')
                    ->label('Kendala')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Ada Kendala' : 'Tidak Ada')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('location')->label('Lokasi')->searchable()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('age_group')->label('Usia')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('occupation')->label('Pekerjaan')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('education')->label('Pendidikan')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (?string $state): string => match ($state) {
                    'submitted' => 'Selesai', 'draft' => 'Draft', 'voided' => 'Dibatalkan', default => ucfirst((string) $state),
                })->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('submitted_at')->label('Waktu Mengisi')->dateTime('d M Y, H:i')->sortable()->placeholder('Belum dikirim'),
            ])
            ->filters([
                SelectFilter::make('institution')
                    ->label('Asal Instansi')
                    ->options(fn (): array => SurveySubmission::query()
                        ->where('assessment_session_id', $this->getOwnerRecord()->getKey())
                        ->where('respondent_type', 'peserta')
                        ->whereNotNull('institution')
                        ->distinct()
                        ->orderBy('institution')
                        ->pluck('institution', 'institution')
                        ->all()),
                SelectFilter::make('main_proctor_name')
                    ->label('Pengawas Ujian')
                    ->options(fn (): array => SurveySubmission::query()
                        ->where('assessment_session_id', $this->getOwnerRecord()->getKey())
                        ->where('respondent_type', 'peserta')
                        ->whereNotNull('main_proctor_name')
                        ->distinct()
                        ->orderBy('main_proctor_name')
                        ->pluck('main_proctor_name', 'main_proctor_name')
                        ->all()),
                SelectFilter::make('has_issue')
                    ->label('Status Kendala')
                    ->options([
                        '1' => 'Ada Kendala',
                        '0' => 'Tidak Ada Kendala',
                    ]),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->recordActions([
                Action::make('link_account')
                    ->label(fn (SurveySubmission $record): string => $record->user_id ? 'Ubah Akun' : 'Kaitkan Akun')
                    ->icon('heroicon-o-link')
                    ->color(fn (SurveySubmission $record): string => $record->user_id ? 'gray' : 'warning')
                    ->modalHeading(fn (SurveySubmission $record): string => 'Kaitkan Akun Peserta · '.($record->respondent_name ?: 'Responden'))
                    ->modalDescription('Hubungkan data kuesioner lama ini ke akun pengguna yang sudah ada atau buatkan akun baru secara otomatis agar seluruh riwayatnya tersinkron.')
                    ->modalWidth('lg')
                    ->fillForm(fn (SurveySubmission $record): array => [
                        'link_mode' => $record->user_id ? 'existing' : (AccountLinkingService::resolveMatchingUserForSubmission($record) ? 'existing' : 'create'),
                        'user_id' => $record->user_id ?: AccountLinkingService::resolveMatchingUserForSubmission($record)?->id,
                        'name' => $record->respondent_name,
                        'email' => $record->respondent_email ?: AccountLinkingService::generateUniquePlaceholderEmail((string) ($record->respondent_name ?: 'peserta'), 'peserta'),
                        'identity_number' => $record->identity_number,
                        'institution' => $record->institution,
                    ])
                    ->schema([
                        Select::make('link_mode')
                            ->label('Metode Pengaitan Akun')
                            ->options([
                                'existing' => 'Kaitkan ke akun pengguna yang sudah ada',
                                'create' => 'Buat akun baru otomatis dari data peserta ini',
                            ])
                            ->live()
                            ->native(false)
                            ->required(),
                        Select::make('user_id')
                            ->label('Pilih Akun Pengguna')
                            ->options(fn (): array => User::query()
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (User $u): array => [$u->id => "{$u->name} ({$u->email})"])
                                ->all())
                            ->searchable()
                            ->native(false)
                            ->visible(fn (Get $get): bool => $get('link_mode') === 'existing')
                            ->required(fn (Get $get): bool => $get('link_mode') === 'existing'),
                        TextInput::make('name')
                            ->label('Nama Lengkap Akun Baru')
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
                            ->label('Asal Instansi')
                            ->visible(fn (Get $get): bool => $get('link_mode') === 'create'),
                        TextInput::make('password')
                            ->label('Password Awal')
                            ->password()
                            ->revealable()
                            ->default('password123')
                            ->visible(fn (Get $get): bool => $get('link_mode') === 'create')
                            ->helperText('Default: password123'),
                    ])
                    ->action(function (SurveySubmission $record, array $data): void {
                        $result = AccountLinkingService::createOrLinkUserFromSubmission($record, $data, auth()->id());

                        Notification::make()
                            ->title('Akun berhasil dikaitkan')
                            ->body("Terhubung ke akun {$result['user']->name} ({$result['user']->email}) · {$result['linked_submissions']} kuesioner tersinkron.")
                            ->success()
                            ->send();
                    }),
                Action::make('view')
                    ->label('Lihat jawaban')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (SurveySubmission $record): string => 'Jawaban · '.($record->respondent_name ?: 'Responden tanpa nama'))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (SurveySubmission $record) => view('filament.resources.assessment-sessions.modals.submission-detail', [
                        'submission' => $record->loadMissing(['formVersion.form', 'formVersion.sections.questions.options', 'answers.question.section', 'answers.options', 'assessmentSession', 'issue']),
                    ])),
            ])
            ->headerActions([
                Action::make('sync_participant_accounts')
                    ->label('Sinkronkan Akun Peserta')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Sinkronkan & Kaitkan Akun Peserta')
                    ->modalDescription('Sistem akan mencocokkan data peserta pada pelaksana ini ke akun yang sudah ada (berdasarkan Email, NIK/NIP, atau Nama), serta membuatkan akun otomatis bagi peserta yang belum memiliki akun.')
                    ->action(function (): void {
                        $stats = AccountLinkingService::syncAllLegacyData(
                            autoCreateStaffAccounts: false,
                            autoCreateParticipantAccounts: true,
                            actorId: auth()->id(),
                            onlySessionId: (int) $this->getOwnerRecord()->getKey(),
                        );

                        Notification::make()
                            ->title('Sinkronisasi akun peserta selesai')
                            ->body("{$stats['linked_submissions']} kuesioner dikaitkan · {$stats['created_users']} akun baru dibuat.")
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
