<?php

declare(strict_types=1);

namespace App\Filament\Pages\Monitoring;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Services\MetabaseSchedulePullService;
use App\Integrations\Metabase\Services\MetabaseScheduleSyncService;
use App\Models\User;
use App\Services\ExamSyncRequestService;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Throwable;

/**
 * Menarik jadwal ujian dari Metabase, menampilkannya untuk diperiksa, lalu menyimpan jadwal
 * yang dipilih ke Data Pelaksana Ujian.
 */
class MetabaseSchedulePage extends Page implements HasTable
{
    use InteractsWithTable;

    public const STATE_READY = 'ready';

    public const STATE_STORED = 'stored';

    public const STATE_BLOCKED = 'blocked';

    private const RATE_LIMIT_KEY = 'metabase-schedule-test';

    private const REQUESTS_PER_MINUTE = 10;

    private const MAX_RANGE_DAYS = 31;

    /** Kegagalan beruntun menandakan Metabase bermasalah, jadi antrean dihentikan. */
    private const MAX_CONSECUTIVE_FAILURES = 3;

    protected string $view = 'filament.pages.monitoring.metabase-schedule';

    protected static ?string $title = 'Jadwal Ujian dari Metabase';

    protected static ?string $navigationLabel = 'Jadwal dari Metabase';

    protected static string|\UnitEnum|null $navigationGroup = 'Metabase';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cloud-arrow-down';

    protected static ?int $navigationSort = 1;

    public function getSubheading(): string
    {
        return (config('integrations.metabase.auto_sync')
            ? 'Jadwal 14 hari ke depan masuk otomatis setiap jam. Halaman ini untuk menarik tanggal lain atau memeriksa isinya. '
            : 'Tarik jadwal, periksa isinya, lalu simpan ke Data Pelaksana Ujian. ')
            .resolve(MetabaseSchedulePullService::class)->connectionSummary();
    }

    /** @var array{from?: string|null, until?: string|null}|null */
    public ?array $range = [];

    /** @var list<array<string, scalar|null>>|null */
    #[Locked]
    public ?array $schedules = null;

    #[Locked]
    public string $fetchedRange = '';

    /** @var list<array<string, scalar|null>> */
    #[Locked]
    public array $participants = [];

    public string $stateFilter = '';

    /** @var list<string> */
    #[Locked]
    public array $saveQueue = [];

    #[Locked]
    public int $saveTotal = 0;

    /** @var array<string, string> pesan kegagalan per ID jadwal */
    #[Locked]
    public array $saveFailures = [];

    #[Locked]
    public int $consecutiveFailures = 0;

    #[Locked]
    public int $accountsCreated = 0;

    #[Locked]
    public int $peopleWithoutAccount = 0;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    public function mount(): void
    {
        $this->rangeForm->fill([
            'from' => now()->startOfMonth()->toDateString(),
            'until' => now()->endOfMonth()->toDateString(),
        ]);
    }

    public function rangeForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('range')
            ->columns(['default' => 1, 'sm' => 2])
            ->components([
                DatePicker::make('from')
                    ->label('Dari tanggal')
                    ->required(),
                DatePicker::make('until')
                    ->label('Sampai tanggal')
                    ->required()
                    ->afterOrEqual('from')
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if (filled($get('from')) && CarbonImmutable::parse($get('from'))->diffInDays(CarbonImmutable::parse($value)) >= self::MAX_RANGE_DAYS) {
                            $fail('Rentang paling lama '.self::MAX_RANGE_DAYS.' hari.');
                        }
                    }),
            ]);
    }

    public function fetchPreset(string $preset): void
    {
        $today = CarbonImmutable::today();
        [$from, $until] = match ($preset) {
            'this_week' => [$today->startOfWeek(), $today->endOfWeek()],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            'next_month' => [$today->addMonthNoOverflow()->startOfMonth(), $today->addMonthNoOverflow()->endOfMonth()],
            default => [$today->startOfMonth(), $today->endOfMonth()],
        };

        $this->rangeForm->fill(['from' => $from->toDateString(), 'until' => $until->toDateString()]);
        $this->fetchSchedules();
    }

    public function fetchSchedules(): void
    {
        abort_unless(self::canAccess(), 403);

        if ($this->saveQueue !== []) {
            return;
        }

        $data = $this->rangeForm->getState();
        $from = CarbonImmutable::parse($data['from']);
        $until = CarbonImmutable::parse($data['until']);
        $schedules = $this->request(fn (MetabaseClient $client): array => $client->fetchSchedules($from->toDateString(), $until->toDateString()));

        if ($schedules === null) {
            return;
        }

        $this->schedules = $schedules;
        $this->fetchedRange = $from->translatedFormat('d M Y').' – '.$until->translatedFormat('d M Y');
        $this->stateFilter = '';
        $this->saveFailures = [];
        $this->saveTotal = 0;
        unset($this->rows);
        $this->resetTable();

        Notification::make()->success()->title(count($schedules).' jadwal ditemukan')->send();
    }

    public function filterByState(string $state): void
    {
        $this->stateFilter = $this->stateFilter === $state ? '' : $state;
        $this->deselectAllTableRecords();
        $this->resetPage();
    }

    /**
     * Jadwal beserta kesiapannya untuk disimpan, dihitung ulang dari database lokal di setiap request.
     *
     * @return Collection<string, array<string, mixed>>
     */
    #[Computed]
    public function rows(): Collection
    {
        $service = resolve(MetabaseScheduleSyncService::class);
        $schedules = collect($this->schedules ?? [])->keyBy('id_jadwal');
        $stored = $service->storedSchedules($schedules->keys()->map(strval(...))->all());

        return $schedules->map(function (array $schedule, int|string $id) use ($service, $stored): array {
            $storedSchedule = $stored[(string) $id] ?? null;
            $reason = $service->rejectionReason($schedule, $storedSchedule !== null);

            return [
                ...$schedule,
                'state' => match (true) {
                    $storedSchedule !== null => self::STATE_STORED,
                    $reason !== null => self::STATE_BLOCKED,
                    default => self::STATE_READY,
                },
                'reason' => $this->saveFailures[(string) $id] ?? $reason,
                'can_save' => $reason === null,
                'session_id' => $storedSchedule['session_id'] ?? null,
                'synced_at' => $storedSchedule['synced_at'] ?? null,
            ];
        });
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Daftar jadwal')
            ->description(fn (): string => $this->fetchedRange)
            ->records(function (?string $search, ?array $filters, ?string $sortColumn, ?string $sortDirection, int $page, int $recordsPerPage): LengthAwarePaginator {
                $rows = $this->filteredRows($search, $filters ?? []);

                if (filled($sortColumn)) {
                    $rows = $rows->sortBy($sortColumn, SORT_NATURAL, $sortDirection === 'desc');
                }

                return new LengthAwarePaginator($rows->forPage($page, $recordsPerPage), $rows->count(), $recordsPerPage, $page);
            })
            ->resolveSelectedRecordsUsing(fn (array $keys, bool $isTrackingDeselectedKeys, array $deselectedKeys): Collection => $isTrackingDeselectedKeys
                ? $this->filteredRows($this->getTableSearch(), $this->tableFilters ?? [])->where('can_save', true)->except($deselectedKeys)
                : $this->rows->only($keys))
            ->checkIfRecordIsSelectableUsing(fn (array $record): bool => $record['can_save'])
            ->searchable()
            ->searchPlaceholder('Cari penyelenggara, lokasi, atau ID')
            ->paginationPageOptions([10, 25, 50])
            ->columns([
                TextColumn::make('penyelenggara')
                    ->label('Penyelenggara')
                    ->extraCellAttributes(['class' => 'min-w-64'])
                    ->weight('bold')
                    ->wrap()
                    ->sortable()
                    ->placeholder('Tidak ditemukan')
                    ->description(fn (array $record): string => collect([
                        $record['nama_sesi'] ?? null,
                        (int) ($record['jumlah_sesi'] ?? 1) > 1 ? 'kegiatan '.$record['jumlah_sesi'].' sesi' : null,
                        'ID '.$record['id_jadwal'],
                    ])->filter()->implode(' · ')),
                TextColumn::make('mulai')
                    ->label('Waktu')
                    ->date('d M Y')
                    ->sortable()
                    ->description(fn (array $record): ?string => self::timeRange($record)),
                TextColumn::make('kode_skema')
                    ->label('Skema')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state, array $record): string => ExamScheme::tryFrom((string) $state)?->getLabel() ?? ($record['nama_skema'] ?? ExamScheme::labelFor($state)))
                    ->placeholder('—'),
                TextColumn::make('jenis_tuk')
                    ->label('Jenis TUK')
                    ->badge()
                    ->color(fn (?string $state): string => TukType::colorFor($state))
                    ->formatStateUsing(fn (?string $state): string => TukType::labelFor($state))
                    ->placeholder('Kosong')
                    ->description(fn (array $record): ?string => filled($record['nama_tuk'] ?? null) ? Str::limit((string) $record['nama_tuk'], 40) : null)
                    ->tooltip(fn (array $record): ?string => $record['alamat_tuk'] ?? null),
                TextColumn::make('peserta_terdaftar')
                    ->label('Peserta')
                    ->sortable()
                    ->formatStateUsing(fn (mixed $state, array $record): string => $state.' / '.($record['kuota'] ?? '—'))
                    ->tooltip('Terdaftar / kuota'),
                TextColumn::make('pengawas')
                    ->label('Pengawas')
                    ->state(fn (array $record): array => MetabaseScheduleSyncService::reportedProctors($record)->pluck('nama')->all())
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->wrap()
                    ->placeholder('Belum ada')
                    ->description(fn (array $record): ?string => match (true) {
                        filled($record['pengawas_penugasan'] ?? null) => 'Dari penugasan',
                        filled($record['pengawas_bap'] ?? null) => 'Dari BAP',
                        default => null,
                    })
                    ->visible(fn (): bool => $this->hasProctorColumn()),
                TextColumn::make('state')
                    ->label('Status simpan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::stateOptions()[$state])
                    ->color(fn (string $state): string => match ($state) {
                        self::STATE_READY => 'info',
                        self::STATE_STORED => 'success',
                        default => 'warning',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        self::STATE_READY => 'heroicon-m-arrow-down-tray',
                        self::STATE_STORED => 'heroicon-m-check-circle',
                        default => 'heroicon-m-exclamation-triangle',
                    })
                    ->wrap()
                    ->description(fn (array $record): ?string => $record['reason']
                        ?? ($record['synced_at'] !== null ? 'Diperbarui '.CarbonImmutable::parse($record['synced_at'])->diffForHumans() : null)),
            ])
            ->filters([
                SelectFilter::make('jenis_tuk')->label('Jenis TUK')->options(TukType::options()),
                SelectFilter::make('kode_skema')->label('Skema')->options(ExamScheme::options()),
            ])
            ->recordActions([
                Action::make('view_participants')
                    ->label('Peserta')
                    ->icon('heroicon-o-users')
                    ->color('gray')
                    ->authorize(fn (): bool => self::canAccess())
                    ->slideOver()
                    ->modalWidth(Width::Large)
                    ->modalHeading(fn (array $record): string => (string) ($record['penyelenggara'] ?? 'Peserta'))
                    ->modalDescription(fn (array $record): string => collect([$record['nama_sesi'] ?? null, self::timeRange($record)])->filter()->implode(' · '))
                    ->mountUsing(function (Action $action, array $record): void {
                        $this->loadParticipants($record) || $action->halt();
                    })
                    ->modalContent(fn (array $record): View => view('filament.pages.monitoring.partials.schedule-participants', [
                        'participants' => $this->participants,
                        'registeredCount' => (int) ($record['peserta_terdaftar'] ?? 0),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('save')
                    ->label(fn (array $record): string => $record['session_id'] === null ? 'Simpan' : 'Perbarui')
                    ->icon(fn (array $record): string => $record['session_id'] === null ? 'heroicon-o-arrow-down-tray' : 'heroicon-o-arrow-path')
                    ->authorize(fn (): bool => self::canAccess())
                    ->visible(fn (array $record): bool => $record['can_save'])
                    ->action(fn (array $record) => $this->startSaving([(string) $record['id_jadwal']])),
                Action::make('open')
                    ->label('Buka')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('success')
                    ->visible(fn (array $record): bool => $record['session_id'] !== null)
                    ->url(fn (array $record): string => AssessmentSessionResource::getUrl('view', ['record' => $record['session_id']])),
            ])
            ->toolbarActions([
                BulkAction::make('save_selected')
                    ->label('Simpan yang dipilih')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->authorize(fn (): bool => self::canAccess())
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records) => $this->startSaving($records->pluck('id_jadwal')->map(strval(...))->values()->all())),
            ])
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading('Tidak ada jadwal yang cocok')
            ->emptyStateDescription('Ubah pencarian atau filter, atau tarik rentang tanggal lain.');
    }

    public function saveAllReadyAction(): Action
    {
        return Action::make('saveAllReady')
            ->label(fn (): string => 'Simpan semua yang siap ('.$this->rows->where('state', self::STATE_READY)->count().')')
            ->icon('heroicon-o-arrow-down-tray')
            ->authorize(fn (): bool => self::canAccess())
            ->requiresConfirmation()
            ->modalHeading('Simpan semua jadwal yang siap?')
            ->modalDescription('Jadwal dan pesertanya disimpan satu per satu, dengan satu request ke Metabase per jadwal. Biarkan halaman ini terbuka sampai selesai.')
            ->modalSubmitActionLabel('Ya, simpan')
            ->action(fn () => $this->startSaving($this->rows->where('state', self::STATE_READY)->pluck('id_jadwal')->map(strval(...))->values()->all()));
    }

    public function updateAllStoredAction(): Action
    {
        return Action::make('updateAllStored')
            ->label(fn (): string => 'Perbarui yang tersimpan ('.$this->updatableRows()->count().')')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->authorize(fn (): bool => self::canAccess())
            ->requiresConfirmation()
            ->modalHeading('Perbarui semua jadwal yang tersimpan?')
            ->modalDescription('Data jadwal, peserta, dan akunnya disamakan lagi dengan Metabase, satu request per jadwal. Status, kehadiran, dan petugas yang ditambahkan manual tidak berubah.')
            ->modalSubmitActionLabel('Ya, perbarui')
            ->action(fn () => $this->startSaving($this->updatableRows()->pluck('id_jadwal')->map(strval(...))->values()->all()));
    }

    public function syncProctorsAction(): Action
    {
        return Action::make('syncProctors')
            ->label('Perbarui pengawas & BAP')
            ->icon('heroicon-o-identification')
            ->color('gray')
            ->authorize(fn (): bool => self::canAccess())
            ->requiresConfirmation()
            ->modalHeading('Perbarui pengawas dan BAP?')
            ->modalDescription('Pengawas di jadwal yang sudah tersimpan disamakan dengan penugasan di PPSDM pada data yang baru ditarik. Jika penugasannya kosong, dipakai nama dari BAP. Isi BAP disimpan terpisah dan tidak mengubah data jadwal.')
            ->modalSubmitActionLabel('Ya, perbarui')
            ->action(function (): void {
                try {
                    $result = resolve(MetabaseScheduleSyncService::class)->syncProctors($this->schedules ?? [], Auth::id());
                } catch (MetabaseSyncException $exception) {
                    Notification::make()->danger()->title('Pengawas belum bisa diisi')->body($exception->getMessage())->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title("Pengawas terisi di {$result['sessions']} kegiatan")
                    ->body("BAP terisi di {$result['reports']} kegiatan. {$result['accounts_created']} akun baru dibuat.".($result['without_account'] > 0 ? " {$result['without_account']} pengawas baru tercatat namanya karena akunnya tidak ditemukan." : ''))
                    ->send();
            });
    }

    private function hasProctorColumn(): bool
    {
        return filled($this->schedules) && MetabaseScheduleSyncService::sendsProctors($this->schedules[0]);
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    private function updatableRows(): Collection
    {
        return $this->rows->where('state', self::STATE_STORED)->where('can_save', true);
    }

    /**
     * Menyimpan satu jadwal dari antrean. Browser memanggilnya berulang agar setiap request singkat
     * dan kemajuannya terlihat.
     *
     * @return array{done: int, total: int, failed: int, finished: bool}
     */
    public function saveNext(): array
    {
        abort_unless(self::canAccess(), 403);

        $scheduleId = array_shift($this->saveQueue);

        if ($scheduleId !== null) {
            $this->saveSchedule($scheduleId);

            if ($this->consecutiveFailures >= self::MAX_CONSECUTIVE_FAILURES && $this->saveQueue !== []) {
                $this->finishSaving(isStopped: true);
            } elseif ($this->saveQueue === []) {
                $this->finishSaving();
            } else {
                $this->skipRender();
            }
        }

        return [
            'done' => $this->saveTotal - count($this->saveQueue),
            'total' => $this->saveTotal,
            'failed' => count($this->saveFailures),
            'finished' => $this->saveQueue === [],
        ];
    }

    public function stopSaving(): void
    {
        if ($this->saveQueue !== []) {
            $this->finishSaving(isStopped: true);
        }
    }

    /**
     * Sesi lain dari kegiatan yang sama ikut disimpan jika belum tersimpan, agar kegiatannya lengkap.
     *
     * @param  list<string>  $scheduleIds
     */
    private function startSaving(array $scheduleIds): void
    {
        if ($this->saveQueue !== []) {
            return;
        }

        $selected = $this->rows->only($scheduleIds)->where('can_save', true);
        $activityIds = $selected->pluck('id_kegiatan')->filter()->unique();
        $siblings = $this->rows
            ->where('state', self::STATE_READY)
            ->filter(static fn (array $row): bool => filled($row['id_kegiatan'] ?? null) && $activityIds->contains($row['id_kegiatan']));
        $scheduleIds = $selected->union($siblings)->keys()->map(strval(...))->values()->all();

        if ($scheduleIds === []) {
            Notification::make()->warning()->title('Tidak ada jadwal yang bisa disimpan')->send();

            return;
        }

        $this->saveQueue = $scheduleIds;
        $this->saveTotal = count($scheduleIds);
        $this->saveFailures = [];
        $this->consecutiveFailures = 0;
        $this->accountsCreated = 0;
        $this->peopleWithoutAccount = 0;
        $this->dispatch('metabase-saving-started', total: $this->saveTotal);
    }

    private function saveSchedule(string $scheduleId): void
    {
        $schedule = collect($this->schedules)->first(static fn (array $schedule): bool => (string) $schedule['id_jadwal'] === $scheduleId);

        try {
            $result = resolve(MetabaseScheduleSyncService::class)->save($schedule, Auth::id());
            $this->accountsCreated += $result['accounts_created'];
            $this->peopleWithoutAccount += $result['without_account'];
            $this->consecutiveFailures = 0;
        } catch (MetabaseRequestException|MetabaseSyncException $exception) {
            $this->saveFailures[$scheduleId] = $exception->getMessage();
            $this->consecutiveFailures++;
        } catch (Throwable $exception) {
            report($exception);
            $this->saveFailures[$scheduleId] = 'Kesalahan internal, lihat log aplikasi.';
            $this->consecutiveFailures++;
        }
    }

    private function finishSaving(bool $isStopped = false): void
    {
        $failedCount = count($this->saveFailures);
        $savedCount = $this->saveTotal - count($this->saveQueue) - $failedCount;
        $remainingCount = count($this->saveQueue);
        $this->saveQueue = [];
        unset($this->rows);
        $matchedCount = $savedCount > 0 ? resolve(ExamSyncRequestService::class)->matchPending() : 0;

        $notification = Notification::make()
            ->title("{$savedCount} jadwal tersimpan".($failedCount > 0 ? ", {$failedCount} gagal" : ''))
            ->body(collect([
                $isStopped ? "Dihentikan. {$remainingCount} jadwal belum diproses." : null,
                $failedCount > 0 ? 'Alasannya tertulis di kolom Status simpan.' : null,
                "{$this->accountsCreated} akun baru dibuat.",
                $matchedCount > 0 ? "{$matchedCount} pengajuan sync terhubung." : null,
                $this->peopleWithoutAccount > 0 ? "{$this->peopleWithoutAccount} orang belum terhubung ke akun: emailnya kosong, tidak valid, atau bentrok, atau nama pengawas di BAP cocok dengan nol atau beberapa akun." : null,
            ])->filter()->implode(' '))
            ->actions([
                Action::make('open_sessions')
                    ->label('Buka Data Pelaksana Ujian')
                    ->button()
                    ->url(AssessmentSessionResource::getUrl()),
            ]);

        ($isStopped || $failedCount > 0 ? $notification->warning()->persistent() : $notification->success())->send();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, array<string, mixed>>
     */
    private function filteredRows(?string $search, array $filters): Collection
    {
        $needle = Str::lower(trim((string) $search));

        return $this->rows
            ->when($this->stateFilter !== '', fn (Collection $rows): Collection => $rows->where('state', $this->stateFilter))
            ->when(filled($filters['jenis_tuk']['value'] ?? null), fn (Collection $rows): Collection => $rows->where('jenis_tuk', $filters['jenis_tuk']['value']))
            ->when(filled($filters['kode_skema']['value'] ?? null), fn (Collection $rows): Collection => $rows->where('kode_skema', $filters['kode_skema']['value']))
            ->when($needle !== '', fn (Collection $rows): Collection => $rows->filter(static fn (array $row): bool => str_contains(
                Str::lower(implode(' ', [$row['penyelenggara'] ?? '', $row['nama_sesi'] ?? '', $row['nama_tuk'] ?? '', $row['alamat_tuk'] ?? '', $row['id_jadwal']])),
                $needle,
            )));
    }

    /**
     * @param  array<string, mixed>  $schedule
     */
    private function loadParticipants(array $schedule): bool
    {
        $participants = $this->request(
            fn (MetabaseClient $client): array => $client->fetchScheduleParticipants((string) $schedule['id_jadwal']),
        );
        $this->participants = $participants ?? [];

        return $participants !== null;
    }

    /**
     * @param  Closure(MetabaseClient): list<array<string, scalar|null>>  $callback
     * @return list<array<string, scalar|null>>|null null jika request tidak dikirim atau gagal
     */
    private function request(Closure $callback): ?array
    {
        if (! RateLimiter::attempt(self::RATE_LIMIT_KEY, self::REQUESTS_PER_MINUTE, static fn (): bool => true)) {
            Notification::make()
                ->warning()
                ->title('Tunggu '.RateLimiter::availableIn(self::RATE_LIMIT_KEY).' detik sebelum mencoba lagi')
                ->send();

            return null;
        }

        try {
            return $callback(resolve(MetabaseClient::class));
        } catch (MetabaseRequestException $exception) {
            Notification::make()
                ->danger()
                ->title('Gagal mengambil data')
                ->body(e($exception->getMessage()))
                ->persistent()
                ->send();

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $schedule
     */
    private static function timeRange(array $schedule): ?string
    {
        if (blank($schedule['mulai'] ?? null) || blank($schedule['selesai'] ?? null)) {
            return null;
        }

        $start = CarbonImmutable::parse($schedule['mulai']);
        $end = CarbonImmutable::parse($schedule['selesai']);

        return $start->format('H:i').' – '.($start->isSameDay($end) ? $end->format('H:i') : $end->translatedFormat('d M Y, H:i'));
    }

    /**
     * @return array<string, string>
     */
    private static function stateOptions(): array
    {
        return [
            self::STATE_READY => 'Siap disimpan',
            self::STATE_STORED => 'Tersimpan',
            self::STATE_BLOCKED => 'Belum bisa disimpan',
        ];
    }

    protected function getViewData(): array
    {
        $counts = $this->rows->countBy('state');

        return [
            'isConfigured' => resolve(MetabaseClient::class)->isScheduleConfigured(),
            'isSchemeMissing' => filled($this->schedules) && ! array_key_exists('kode_skema', $this->schedules[0]),
            'isOrganizerMissing' => filled($this->schedules) && ! array_key_exists('id_akun_penyelenggara', $this->schedules[0]),
            'isProctorMissing' => filled($this->schedules) && ! array_key_exists('pengawas_penugasan', $this->schedules[0]),
            'isReportMissing' => filled($this->schedules) && ! array_key_exists('bap_id', $this->schedules[0]),
            'isProctorDirectoryMissing' => ! resolve(MetabaseClient::class)->isProctorDirectoryConfigured(),
            'updatableCount' => $this->updatableRows()->count(),
            'cards' => [
                ['state' => '', 'label' => 'Semua jadwal', 'count' => $this->rows->count(), 'hint' => number_format((int) $this->rows->sum('peserta_terdaftar'), 0, ',', '.').' peserta', 'dot' => 'bg-gray-400'],
                ['state' => self::STATE_READY, 'label' => 'Siap disimpan', 'count' => $counts[self::STATE_READY] ?? 0, 'hint' => 'Data lengkap', 'dot' => 'bg-info-500'],
                ['state' => self::STATE_STORED, 'label' => 'Tersimpan', 'count' => $counts[self::STATE_STORED] ?? 0, 'hint' => 'Ada di Data Pelaksana Ujian', 'dot' => 'bg-success-500'],
                ['state' => self::STATE_BLOCKED, 'label' => 'Belum bisa disimpan', 'count' => $counts[self::STATE_BLOCKED] ?? 0, 'hint' => 'Perlu dilengkapi di Metabase', 'dot' => 'bg-warning-500'],
            ],
        ];
    }
}
