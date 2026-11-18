<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Models\AssessmentSession;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PelaksanaRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Penyelenggara';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-building-office-2';

    protected static ?string $recordTitleAttribute = 'respondent_name';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->submissions()->where('respondent_type', 'pelaksana')->count();

        return (string) $count;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if ($ownerRecord instanceof AssessmentSession && $ownerRecord->delivery_mode === 'online') {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Respons Penyelenggara (Pelaksana)')
            ->description('Jawaban evaluasi penyelenggaraan dan kinerja pengawas yang diisi oleh Pelaksana Uji Kompetensi (Onsite/Daerah).')
            ->modifyQueryUsing(fn ($query) => $query->where('respondent_type', 'pelaksana')->with(['user', 'formVersion.form', 'formVersion.sections.questions.options', 'answers.question.section', 'answers.options', 'assessmentSession', 'issue']))
            ->columns([
                TextColumn::make('respondent_name')->label('Pelaksana Uji Kompetensi')->searchable()->sortable()->weight('bold')->placeholder('Tanpa nama'),
                TextColumn::make('user.name')
                    ->label('Akun Terkait')
                    ->badge()
                    ->color(fn (SurveySubmission $record): string => $record->user_id ? 'success' : 'gray')
                    ->formatStateUsing(fn (?string $state, SurveySubmission $record): string => $record->user_id ? '✓ '.($state ?: 'Terhubung') : 'Belum terkait')
                    ->placeholder('Belum terkait')
                    ->toggleable(),
                TextColumn::make('main_proctor_name')->label('Pengawas Ujian')->searchable()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('facilitator_name')->label('Fasilitator Pelatihan')->searchable()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('location')->label('Lokasi TUK')->searchable()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('assessment_date')->label('Tgl. Pelaksanaan')->date('d M Y')->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('linked_exam_summary')
                    ->label('Relasi Pengawas & Peserta')
                    ->badge()
                    ->color('info')
                    ->state(function (SurveySubmission $record): string {
                        if (! $record->assessment_session_id) {
                            return '—';
                        }
                        $proctorName = trim((string) $record->main_proctor_name);
                        $pesertaQuery = SurveySubmission::query()
                            ->where('assessment_session_id', $record->assessment_session_id)
                            ->where('respondent_type', 'peserta');
                        $pengawasQuery = SurveySubmission::query()
                            ->where('assessment_session_id', $record->assessment_session_id)
                            ->where('respondent_type', 'pengawas');

                        if ($proctorName !== '') {
                            $pesertaQuery->whereRaw('LOWER(TRIM(main_proctor_name)) = ?', [mb_strtolower($proctorName)]);
                            $pengawasQuery->where(function ($q) use ($proctorName): void {
                                $q->whereRaw('LOWER(TRIM(respondent_name)) = ?', [mb_strtolower($proctorName)])
                                    ->orWhereRaw('LOWER(TRIM(main_proctor_name)) = ?', [mb_strtolower($proctorName)]);
                            });
                        }

                        return $pengawasQuery->count().' Pengawas · '.$pesertaQuery->count().' Peserta';
                    })
                    ->toggleable(),
                TextColumn::make('has_issue')
                    ->label('Kendala')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Ada Kendala' : 'Tidak Ada')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('respondent_email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (?string $state): string => match ($state) {
                    'submitted' => 'Selesai', 'draft' => 'Draft', 'voided' => 'Dibatalkan', default => ucfirst((string) $state),
                }),
                TextColumn::make('submitted_at')->label('Waktu Mengisi')->dateTime('d M Y, H:i')->sortable()->placeholder('Belum dikirim'),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->recordActions([
                Action::make('link_account')
                    ->label(fn (SurveySubmission $record): string => $record->user_id ? 'Ubah Akun' : 'Kaitkan Akun')
                    ->icon('heroicon-o-link')
                    ->color(fn (SurveySubmission $record): string => $record->user_id ? 'gray' : 'warning')
                    ->modalHeading(fn (SurveySubmission $record): string => 'Kaitkan Akun Penyelenggara · '.($record->respondent_name ?: $record->execution_label ?: 'Penyelenggara'))
                    ->modalDescription('Hubungkan respon penyelenggara ini ke akun pengguna dan otomatis tugaskan sebagai Penyelenggara pada Data Pelaksana Ujian terkait.')
                    ->modalWidth('lg')
                    ->fillForm(fn (SurveySubmission $record): array => [
                        'link_mode' => $record->user_id ? 'existing' : (AccountLinkingService::resolveMatchingUserForSubmission($record) ? 'existing' : 'create'),
                        'user_id' => $record->user_id ?: AccountLinkingService::resolveMatchingUserForSubmission($record)?->id,
                        'name' => $record->respondent_name ?: $record->execution_label,
                        'institution' => $record->execution_label ?: $record->respondent_name,
                        'email' => $record->respondent_email ?: AccountLinkingService::generateUniquePlaceholderEmail((string) ($record->respondent_name ?: $record->execution_label ?: 'pelaksana'), 'pelaksana'),
                    ])
                    ->schema([
                        Select::make('link_mode')
                            ->label('Metode Pengaitan Akun')
                            ->options([
                                'existing' => 'Kaitkan ke akun pengguna yang sudah ada',
                                'create' => 'Buat akun Penyelenggara baru otomatis & kaitkan seluruh riwayatnya',
                            ])
                            ->live()
                            ->native(false)
                            ->required(),
                        Select::make('user_id')
                            ->label('Pilih Akun Penyelenggara')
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
                            ->label('Nama Penyelenggara / Pelaksana Uji')
                            ->visible(fn (Get $get): bool => $get('link_mode') === 'create')
                            ->required(fn (Get $get): bool => $get('link_mode') === 'create'),
                        TextInput::make('institution')
                            ->label('Instansi Pelaksana Uji Kompetensi')
                            ->visible(fn (Get $get): bool => $get('link_mode') === 'create'),
                        TextInput::make('email')
                            ->label('Email Login')
                            ->email()
                            ->visible(fn (Get $get): bool => $get('link_mode') === 'create')
                            ->required(fn (Get $get): bool => $get('link_mode') === 'create'),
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
                            ->title('Akun Penyelenggara berhasil dikaitkan')
                            ->body("Terhubung ke {$result['user']->name} · {$result['linked_submissions']} kuesioner & {$result['linked_sessions']} penugasan pelaksana ujian tersinkron.")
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
                Action::make('sync_organizer_accounts')
                    ->label('Sinkronkan Akun Penyelenggara')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Sinkronkan & Kaitkan Akun Penyelenggara')
                    ->modalDescription('Sistem akan mencocokkan nama Pelaksana Uji Kompetensi ke akun yang ada atau membuatkan akun Penyelenggara otomatis beserta penugasan programnya.')
                    ->action(function (): void {
                        $stats = AccountLinkingService::syncAllLegacyData(
                            autoCreateStaffAccounts: true,
                            autoCreateParticipantAccounts: false,
                            actorId: auth()->id(),
                            onlySessionId: (int) $this->getOwnerRecord()->getKey(),
                        );

                        Notification::make()
                            ->title('Sinkronisasi akun penyelenggara selesai')
                            ->body("{$stats['linked_submissions']} kuesioner dikaitkan · {$stats['created_users']} akun baru dibuat.")
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
