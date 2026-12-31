<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Tables;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Filament\Resources\AssessmentSessionReports\AssessmentSessionReportResource;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\AssessmentSessions\Pages\ListAssessmentSessions;
use App\Filament\Resources\AssessmentSessions\Pages\ViewAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Schemas\AssessmentSessionForm;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionReport;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AssessmentSessionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading(fn (ListAssessmentSessions $livewire): string => $livewire->getContextualTableHeading())
            ->description(fn (ListAssessmentSessions $livewire): string => $livewire->getContextualTableDescription())
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['metabaseMapping', 'report'])->withCount([
                'slots',
                'submissions as responses_count' => fn (Builder $q) => $q->whereIn('status', ['submitted', 'completed']),
                'participantMembers as absent_from_exam_count' => fn (Builder $members) => $members->absentFromExam(),
                'submissions as peserta_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'peserta'),
                'submissions as pengawas_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'pengawas'),
                'submissions as pelaksana_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'pelaksana'),
                'issues as issues_count' => fn (Builder $q) => $q->where('has_issue', true),
            ]))
            ->columns([
                TextColumn::make('name')
                    ->label('Pelaksana Uji')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->width('22rem')
                    ->limit(38)
                    ->tooltip(function (AssessmentSession $record): ?string {
                        $proctors = self::proctors($record);

                        if (mb_strlen($record->name) <= 38 && $proctors === []) {
                            return null;
                        }

                        return $record->name.($proctors !== [] ? "\nPengawas: ".implode(', ', $proctors) : '');
                    })
                    ->description(function (AssessmentSession $record): ?string {
                        $proctors = self::proctors($record);
                        if ($proctors === []) {
                            return null;
                        }

                        $description = 'Pengawas: '.str($proctors[0])->limit(22)->toString();
                        $otherProctorsCount = count($proctors) - 1;

                        return $otherProctorsCount > 0
                            ? $description.' +'.$otherProctorsCount.' lainnya'
                            : $description;
                    }),
                TextColumn::make('delivery_mode')
                    ->label('Jenis TUK')
                    ->badge()
                    ->color(fn (?string $state): string => TukType::colorFor($state))
                    ->formatStateUsing(fn (?string $state): string => TukType::labelFor($state)),
                TextColumn::make('exam_scheme')
                    ->label('Skema Ujian')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => ExamScheme::labelFor($state))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('source')
                    ->label('Sumber')
                    ->state(fn (AssessmentSession $record): string => $record->isManagedByMetabase() ? 'Metabase' : 'Manual')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Metabase' ? 'info' : 'gray')
                    ->tooltip(fn (AssessmentSession $record): ?string => $record->metabaseMapping?->last_synced_at !== null
                        ? 'Terakhir disinkronkan '.$record->metabaseMapping->last_synced_at->diffForHumans()
                        : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('attendance_summary')
                    ->label('Terdaftar / Hadir')
                    ->state(fn (AssessmentSession $record): string => implode(' / ', [
                        $record->registered_participants !== null ? number_format($record->registered_participants, 0, ',', '.') : '—',
                        $record->present_participants !== null ? number_format($record->present_participants, 0, ',', '.') : '—',
                    ]))
                    ->badge()
                    ->color(fn (AssessmentSession $record): string => match ($record->is_attendance_matched) {
                        true => 'success',
                        false => 'warning',
                        default => 'gray',
                    })
                    ->tooltip('Jumlah peserta terdaftar / jumlah hadir menurut Pengawas')
                    ->toggleable(),
                TextColumn::make('report_status')
                    ->label('BAP')
                    ->badge()
                    ->state(fn (AssessmentSession $record): string => $record->report !== null ? 'Sudah ada' : 'Belum ada')
                    ->color(fn (string $state): string => $state === 'Sudah ada' ? 'success' : 'gray')
                    ->action(self::reportAction())
                    ->toggleable(),
                TextColumn::make('passed')
                    ->label('Lulus')
                    ->state(fn (AssessmentSession $record): ?string => AssessmentSessionReport::withRate(self::report($record)?->passed, self::report($record)?->passRate()))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('failed')
                    ->label('Tidak Lulus')
                    ->state(fn (AssessmentSession $record): ?string => AssessmentSessionReport::withRate(self::report($record)?->failed(), self::report($record)?->failureRate()))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('scores')
                    ->label('Nilai Tertinggi / Terendah')
                    ->state(fn (AssessmentSession $record): ?string => self::report($record)?->highest_score === null
                        ? null
                        : $record->report->highest_score.' / '.($record->report->actualLowestScore() ?? '—'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('peserta_submissions_count')
                    ->label('Mengisi Kuesioner')
                    ->badge()
                    ->url(fn (AssessmentSession $record): ?string => self::responsesUrl($record, RespondentType::PESERTA))
                    ->color('primary')
                    ->formatStateUsing(function ($state, AssessmentSession $record): string {
                        $count = (int) $state;
                        $rate = $record->participationRate($count);

                        return $rate !== null
                            ? number_format($count, 0, ',', '.')." ({$rate}%)"
                            : number_format($count, 0, ',', '.');
                    })
                    ->sortable(),
                TextColumn::make('pengawas_submissions_count')
                    ->label('Pengawas')
                    ->badge()
                    ->url(fn (AssessmentSession $record): ?string => self::responsesUrl($record, RespondentType::PENGAWAS))
                    ->color(fn (AssessmentSession $record): string => $record->delivery_mode === 'online' ? 'gray' : 'warning')
                    ->formatStateUsing(fn ($state, AssessmentSession $record): string => $record->delivery_mode === 'online' ? '—' : (string) ((int) $state))
                    ->sortable(),
                TextColumn::make('pelaksana_submissions_count')
                    ->label('Penyelenggara')
                    ->badge()
                    ->url(fn (AssessmentSession $record): ?string => self::responsesUrl($record, RespondentType::PELAKSANA))
                    ->color(fn (AssessmentSession $record): string => $record->delivery_mode === 'online' ? 'gray' : 'success')
                    ->formatStateUsing(fn ($state, AssessmentSession $record): string => $record->delivery_mode === 'online' ? '—' : (string) ((int) $state))
                    ->sortable(),
                TextColumn::make('issues_count')
                    ->label('Kendala')
                    ->badge()
                    ->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray')
                    ->formatStateUsing(fn ($state): string => (int) $state > 0 ? $state.' kendala' : '0')
                    ->sortable(),
                TextColumn::make('location')
                    ->label('Lokasi TUK')
                    ->state(fn (AssessmentSession $record): ?string => $record->displayLocation() ?? $record->report?->location)
                    ->placeholder(fn (AssessmentSession $record): string => $record->isOnline() ? 'Daring (Online)' : 'Belum diisi')
                    ->limit(36)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (?string $state): string => match ($state) {
                    'scheduled' => 'Terjadwal',
                    'open' => 'Dibuka',
                    'closed' => 'Ditutup',
                    'cancelled' => 'Dibatalkan',
                    default => 'Draft',
                })->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('starts_at')
                    ->label('Tanggal Pelaksanaan')
                    ->state(function (AssessmentSession $record): ?string {
                        if ($record->starts_at) {
                            return $record->starts_at->translatedFormat('d M Y');
                        }
                        $metaDate = $record->metadata['assessment_date'] ?? null;
                        if (is_string($metaDate) && $metaDate !== '') {
                            try {
                                return Carbon::parse($metaDate)->translatedFormat('d M Y');
                            } catch (\Throwable) {
                                return $metaDate;
                            }
                        }

                        return null;
                    })
                    ->description(function (AssessmentSession $record): ?string {
                        if ($record->starts_at && $record->ends_at) {
                            return $record->starts_at->format('H:i').' – '.$record->ends_at->format('H:i').' WIB'.($record->slots_count > 1 ? ' · '.$record->slots_count.' sesi' : '');
                        }
                        if (! $record->starts_at && ! empty($record->metadata['assessment_date'])) {
                            $endDate = $record->metadata['assessment_date_end'] ?? null;
                            if ($endDate && $endDate !== $record->metadata['assessment_date']) {
                                try {
                                    return 's/d '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
                                } catch (\Throwable) {
                                }
                            }

                            return 'Waktu mulai/selesai belum diatur';
                        }

                        return null;
                    })
                    ->placeholder('Belum diatur')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('assessment_date')
                    ->label('Tanggal Pelaksanaan')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Tanggal mulai')
                            ->native(false),
                        DatePicker::make('until')
                            ->label('Tanggal selesai')
                            ->native(false)
                            ->afterOrEqual('from'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $startDate = $data['from'] ?? null;
                        $endDate = $data['until'] ?? null;

                        if (blank($startDate) && blank($endDate)) {
                            return $query;
                        }

                        if (filled($startDate)) {
                            self::applyAssessmentDateBound($query, '>=', (string) $startDate);
                        }

                        if (filled($endDate)) {
                            self::applyAssessmentDateBound($query, '<=', (string) $endDate);
                        } elseif (filled($startDate)) {
                            self::applyAssessmentDateBound($query, '<=', now()->toDateString());
                        }

                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $startDate = $data['from'] ?? null;
                        $endDate = $data['until'] ?? null;
                        $indicators = [];

                        if (filled($startDate)) {
                            $indicators['from'] = Indicator::make(
                                'Tanggal mulai: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y'),
                            );
                        }

                        if (filled($endDate)) {
                            $indicators['until'] = Indicator::make(
                                'Tanggal selesai: '.Carbon::parse((string) $endDate)->translatedFormat('d M Y'),
                            );
                        }

                        return $indicators;
                    }),
                SelectFilter::make('delivery_mode')
                    ->label('Jenis TUK')
                    ->options(TukType::options()),
                SelectFilter::make('missing_staff')
                    ->label('Petugas Belum Lengkap')
                    ->options(array_intersect_key(RespondentType::LABELS, array_flip(RespondentType::ASSIGNED_STAFF)))
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        in_array($data['value'] ?? null, RespondentType::ASSIGNED_STAFF, true),
                        fn (Builder $query): Builder => $query
                            ->where(fn (Builder $sessions): Builder => $sessions
                                ->whereDoesntHave('sessionMembers', fn (Builder $members): Builder => $members->where('role', $data['value']))
                                ->orWhereHas('sessionMembers', fn (Builder $members): Builder => $members
                                    ->where('role', $data['value'])
                                    ->whereNull('user_id')
                                    ->whereNull('email')))
                            ->when($data['value'] === RespondentType::ASESOR, fn (Builder $query): Builder => $query
                                ->whereRelation('questionnaireLevel', 'code', NonLevelOneClusterCatalog::LEVEL_CODE)),
                    )),
                SelectFilter::make('report')
                    ->label('BAP')
                    ->options(['available' => 'Sudah ada', 'missing' => 'Belum ada'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'available' => $query->has('report'),
                        'missing' => $query->doesntHave('report'),
                        default => $query,
                    }),
                SelectFilter::make('status')
                    ->label('Status Agenda')
                    ->options([
                        'open' => 'Dibuka',
                        'scheduled' => 'Terjadwal',
                        'closed' => 'Ditutup',
                        'draft' => 'Draft',
                        'cancelled' => 'Dibatalkan',
                    ]),
                SelectFilter::make('is_attendance_matched')
                    ->label('Verifikasi Kehadiran Pengawas')
                    ->options([
                        '1' => 'Sesuai Daftar',
                        '0' => 'Tidak Sesuai / Ada Selisih',
                    ]),
            ], layout: FiltersLayout::Dropdown)
            ->filtersFormMaxHeight('min(60vh, 400px)')
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->headerActions([
                Action::make('table_guide')
                    ->label('Panduan')
                    ->icon('heroicon-o-information-circle')
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Panduan penggunaan tabel')
                    ->modalHeading('Panduan Data Pelaksana Ujian')
                    ->modalDescription('Gunakan tab level untuk melihat sesi per level. Badge tab menunjukkan jumlah sesi yang sesuai dengan filter aktif. Tanggal mulai saja menyaring sampai hari ini, tanggal selesai saja menyaring semua tanggal sebelumnya, dan mengisi keduanya membatasi rentang. Setiap tanggal yang diisi dihitung satu filter. Filter lainnya serta pencarian juga dapat digunakan untuk mempersempit daftar. Tombol Pilih kolom menyembunyikan kolom yang tidak diperlukan. Kolom Terdaftar / Hadir menampilkan jumlah peserta terdaftar dibanding jumlah hadir menurut Pengawas. Tombol Verifikasi Kehadiran digunakan untuk memperbarui angka kehadiran.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn () => null),
            ])
            ->defaultSort('starts_at', 'desc')
            ->recordActions([
                ViewAction::make()->label('Lihat'),
                Action::make('responses')
                    ->label('Kuesioner')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->disabled(fn (AssessmentSession $record): bool => (int) $record->responses_count === 0)
                    ->tooltip(fn (AssessmentSession $record): string => (int) $record->responses_count === 0 ? 'Belum ada yang mengisi' : 'Lihat siapa yang mengisi dan jawabannya')
                    ->url(fn (AssessmentSession $record): string => AssessmentSessionResource::getUrl('view', ['record' => $record, ViewAssessmentSession::RESPONSES_PARAMETER => 'semua'])),
                ActionGroup::make([
                    self::reportAction(),
                    EditAction::make()->label('Kelola'),
                    Action::make('verify_attendance')
                        ->label('Verifikasi Kehadiran')
                        ->icon('heroicon-o-user-group')
                        ->color('info')
                        ->visible(fn (AssessmentSession $record): bool => ! $record->isAttendanceManagedByMetabase())
                        ->modalHeading(fn (AssessmentSession $record): string => 'Verifikasi Kehadiran Peserta · '.$record->name)
                        ->modalDescription('Isi jumlah peserta terdaftar dan jumlah peserta yang hadir menurut Pengawas untuk mengevaluasi rasio partisipasi pengisian kuesioner.')
                        ->modalWidth('lg')
                        ->fillForm(fn (AssessmentSession $record): array => [
                            'registered_participants' => $record->registered_participants,
                            'present_participants' => $record->present_participants,
                            'is_attendance_matched' => $record->is_attendance_matched === null ? null : ($record->is_attendance_matched ? 1 : 0),
                            'attendance_notes' => $record->attendance_notes,
                        ])
                        ->schema([
                            TextInput::make('registered_participants')
                                ->label('Jumlah Peserta Terdaftar')
                                ->disabled(fn (AssessmentSession $record): bool => $record->isManagedByMetabase())
                                ->numeric()
                                ->minValue(0)
                                ->suffix('peserta')
                                ->live(debounce: 200)
                                ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                    $present = $get('present_participants');
                                    if ($state !== null && $state !== '' && $present !== null && $present !== '') {
                                        $set('is_attendance_matched', (int) $state === (int) $present ? 1 : 0);
                                    }
                                }),
                            TextInput::make('present_participants')
                                ->label('Jumlah Total Peserta Hadir (Diisi Pengawas)')
                                ->numeric()
                                ->minValue(0)
                                ->required()
                                ->suffix('peserta')
                                ->live(debounce: 200)
                                ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                    $registered = $get('registered_participants');
                                    if ($state !== null && $state !== '' && $registered !== null && $registered !== '') {
                                        $set('is_attendance_matched', (int) $registered === (int) $state ? 1 : 0);
                                    }
                                }),
                            Select::make('is_attendance_matched')
                                ->label('Apakah Kehadiran Sesuai Daftar?')
                                ->options([
                                    1 => 'Sesuai (Seluruh peserta terdaftar hadir)',
                                    0 => 'Tidak Sesuai (Terdapat peserta tidak hadir / selisih)',
                                ])
                                ->native(false)
                                ->required(),
                            Textarea::make('attendance_notes')
                                ->label('Catatan Kehadiran / Selisih (Opsional)')
                                ->rows(2)
                                ->maxLength(1000),
                        ])
                        ->action(function (AssessmentSession $record, array $data): void {
                            $record->update([
                                ...(array_key_exists('registered_participants', $data) ? ['registered_participants' => filled($data['registered_participants']) ? (int) $data['registered_participants'] : null] : []),
                                'present_participants' => isset($data['present_participants']) && $data['present_participants'] !== '' ? (int) $data['present_participants'] : null,
                                'is_attendance_matched' => isset($data['is_attendance_matched']) && $data['is_attendance_matched'] !== '' ? (bool) $data['is_attendance_matched'] : null,
                                'attendance_notes' => $data['attendance_notes'] ?? null,
                                'attendance_recorded_by' => auth()->id(),
                                'attendance_recorded_at' => now(),
                            ]);

                            Notification::make()
                                ->title('Data kehadiran berhasil diverifikasi')
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkAction::make('assign_staff')
                    ->label('Tugaskan petugas')
                    ->icon('heroicon-o-user-plus')
                    ->authorizeIndividualRecords('update')
                    ->modalHeading('Tugaskan petugas ke jadwal yang dipilih')
                    ->modalDescription('Petugas yang sudah ada tidak dihapus. Asesor hanya ditugaskan ke jadwal Non Level 1.')
                    ->modalSubmitActionLabel('Tugaskan')
                    ->schema(array_map(static fn (string $role): Select => Select::make($role)
                        ->label(RespondentType::label($role))
                        ->options(fn (): array => AssessmentSessionForm::staffOptions($role))
                        ->multiple()
                        ->searchable()
                        ->native(false), RespondentType::ASSIGNED_STAFF))
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records, array $data): void {
                        $assignmentCount = $records->loadMissing('questionnaireLevel')->sum(fn (AssessmentSession $session): int => array_sum(array_map(
                            static fn (string $role): int => $session->assignStaff($role, $data[$role] ?? [], auth()->id()),
                            RespondentType::ASSIGNED_STAFF,
                        )));

                        $assignmentCount > 0
                            ? Notification::make()->success()->title("{$assignmentCount} penugasan baru di {$records->count()} jadwal")->send()
                            : Notification::make()->warning()->title('Tidak ada penugasan baru')->body('Belum ada petugas yang dipilih, sudah ditugaskan, atau tidak sesuai level jadwalnya.')->send();
                    }),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Detail ujian dengan daftar orangnya sudah tersaring ke yang mengisi, langsung di tabel jenis responden itu.
     */
    private static function responsesUrl(AssessmentSession $record, string $respondentType): ?string
    {
        return (int) $record->getAttribute($respondentType.'_submissions_count') > 0
            ? AssessmentSessionResource::getUrl('view', ['record' => $record, ViewAssessmentSession::RESPONSES_PARAMETER => $respondentType])
            : null;
    }

    private static function reportAction(): Action
    {
        return AssessmentSessionReportResource::documentAction(fn (AssessmentSession $record): AssessmentSession => $record);
    }

    /**
     * Persentase BAP dihitung dari kegiatannya, jadi relasinya diisi agar tidak memuat ulang dari database.
     */
    private static function report(AssessmentSession $record): ?AssessmentSessionReport
    {
        return $record->report?->setRelation('assessmentSession', $record->withoutRelations());
    }

    /**
     * @return list<string>
     */
    private static function proctors(AssessmentSession $record): array
    {
        $proctors = $record->metadata['proctors'] ?? [];
        if (! is_array($proctors)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(
                static fn (mixed $proctor): string => trim(is_scalar($proctor) ? (string) $proctor : ''),
                $proctors,
            ),
            static fn (string $proctor): bool => $proctor !== '',
        )));
    }

    private static function applyAssessmentDateBound(Builder $query, string $operator, string $date): void
    {
        $query->where(function (Builder $query) use ($operator, $date): void {
            $query
                ->whereDate('starts_at', $operator, $date)
                ->orWhere(function (Builder $query) use ($operator, $date): void {
                    $query
                        ->whereNull('starts_at')
                        ->whereDate('metadata->assessment_date', $operator, $date);
                });
        });
    }
}
