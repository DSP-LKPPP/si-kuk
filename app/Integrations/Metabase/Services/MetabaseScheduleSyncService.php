<?php

declare(strict_types=1);

namespace App\Integrations\Metabase\Services;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Enums\Security\RoleName;
use App\Integrations\AssessmentSessions\Models\ApiAssessmentSessionMapping;
use App\Integrations\AssessmentSessions\Models\ApiSyncLog;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Models\ApiUserMapping;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\AssessmentSessionSlot;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\User;
use App\Support\ProctorNames;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menyimpan satu jadwal ujian Metabase beserta pesertanya ke Data Pelaksana Ujian. Jadwal dengan
 * id_kegiatan yang sama menjadi sesi-sesi di dalam satu kegiatan. Menyimpan ulang jadwal yang sama memperbarui data lama. Metabase menentukan nama, waktu, lokasi, jenis TUK, dan
 * skema; status, kehadiran, serta perpanjangan waktu selesai tetap dikelola di aplikasi ini.
 */
class MetabaseScheduleSyncService
{
    private const QUESTIONNAIRE_TYPE_CODE = 'uji_kompetensi';

    private const CANCELED = 'CANCELED';

    /** Awalan ID bagi pengawas yang namanya tertulis di BAP tetapi akunnya tidak ditemukan. */
    private const UNMATCHED_PROCTOR_PREFIX = 'bap:';

    private const PROCTOR_COLUMNS = ['pengawas_penugasan', 'pengawas_bap'];

    /** Kolom question jadwal yang berisi BAP => kolom assessment_session_reports. */
    private const REPORT_COLUMNS = [
        'bap_id' => 'external_id',
        'bap_jumlah' => 'source_count',
        'hadir_per_kegiatan' => 'attended',
        'bap_lulus' => 'passed',
        'bap_diskualifikasi' => 'disqualified',
        'bap_nilai_tertinggi' => 'highest_score',
        'bap_nilai_terendah' => 'lowest_score',
        'bap_persen_lulus' => 'pass_percentage',
        'bap_keterangan' => 'notes',
        'bap_lokasi' => 'location',
        'bap_mulai' => 'starts_at',
        'bap_selesai' => 'ends_at',
        'bap_dibuat' => 'reported_at',
    ];

    /** Data diri pengawas dari question pengguna yang ikut disimpan ke profilnya. */
    private const PERSONAL_COLUMNS = ['nip', 'nik', 'nrp', 'exam_number', 'birth_date', 'handphone', 'gender', 'last_education', 'employment'];

    private const PROCTOR_DIRECTORY_CACHE_KEY = 'metabase.proctor-directory';

    public function __construct(
        private readonly MetabaseClient $client,
        private readonly MetabaseUserSyncService $userSync,
    ) {}

    /**
     * Alasan jadwal tidak dapat disimpan, atau null jika siap disimpan.
     *
     * @param  array<string, scalar|null>  $schedule
     */
    public function rejectionReason(array $schedule, bool $isStored): ?string
    {
        return match (true) {
            ($schedule['status'] ?? null) === self::CANCELED => $isStored ? null : 'Dibatalkan di Metabase',
            ($schedule['status'] ?? null) !== 'APPROVED' => 'Belum disetujui di Metabase',
            TukType::tryFrom((string) ($schedule['jenis_tuk'] ?? '')) === null => 'Jenis TUK kosong atau tidak dikenal',
            ! array_key_exists('kode_skema', $schedule) => 'Question belum mengirim kode_skema',
            ExamScheme::tryFrom((string) ($schedule['kode_skema'] ?? '')) === null => 'Skema ujian kosong atau tidak dikenal',
            blank($schedule['penyelenggara'] ?? null) && blank($schedule['nama_sesi'] ?? null) => 'Nama penyelenggara kosong',
            blank($schedule['mulai'] ?? null) || blank($schedule['selesai'] ?? null) => 'Waktu ujian kosong',
            default => null,
        };
    }

    /**
     * @param  list<string>  $scheduleIds
     * @return array<string, array{session_id: int, synced_at: string|null}> per ID jadwal Metabase
     */
    public function storedSchedules(array $scheduleIds): array
    {
        return ApiAssessmentSessionMapping::query()
            ->whereRelation('provider', 'code', MetabaseClient::PROVIDER_CODE)
            ->whereIn('external_id', $scheduleIds)
            ->get(['external_id', 'assessment_session_id', 'last_synced_at'])
            ->mapWithKeys(static fn (ApiAssessmentSessionMapping $mapping): array => [$mapping->external_id => [
                'session_id' => (int) $mapping->assessment_session_id,
                'synced_at' => $mapping->last_synced_at?->toDateTimeString(),
            ]])
            ->all();
    }

    /**
     * Mengirim satu request peserta ke Metabase; jadwal batal tidak membutuhkan request.
     *
     * @param  array<string, scalar|null>  $schedule  satu baris hasil MetabaseClient::fetchSchedules()
     * @return array{session: AssessmentSession, created: bool, participants: int, accounts_created: int, without_account: int}
     */
    public function save(array $schedule, ?int $triggeredBy = null): array
    {
        $schedule = array_map(static fn (mixed $value): mixed => is_string($value) ? trim($value) : $value, $schedule);
        $provider = $this->provider();
        $syncLog = $this->startLog($provider, $triggeredBy);

        try {
            $this->validate($schedule);
            $participants = $schedule['status'] === self::CANCELED ? null : $this->fetchParticipants($schedule);
            $proctors = $participants === null ? collect() : $this->withPersonalData($provider, $this->identifyProctors($this->activityProctors($provider, $schedule)));
            $result = DB::transaction(fn (): array => $this->store($provider, $schedule, $participants, $proctors));
        } catch (Throwable $exception) {
            $this->failLog($syncLog, $exception);

            throw $exception;
        }

        $syncLog->update([
            'status' => 'success',
            'sessions_synced' => 1,
            'actors_synced' => $result['participants'],
            'message' => 'Jadwal '.$schedule['id_jadwal'].($result['created'] ? ' disimpan.' : ' diperbarui.'),
            'finished_at' => now(),
        ]);

        return $result;
    }

    /**
     * Mengisi pengawas dan BAP jadwal yang sudah tersimpan dari baris jadwal yang sudah ditarik, tanpa request
     * tambahan. Penugasan bisa berubah menjelang ujian dan BAP baru terisi sesudahnya.
     *
     * @param  list<array<string, scalar|null>>  $schedules
     * @return array{sessions: int, reports: int, accounts_created: int, without_account: int}
     */
    public function syncProctors(array $schedules, ?int $triggeredBy = null): array
    {
        $provider = $this->provider();
        $syncLog = $this->startLog($provider, $triggeredBy);
        $result = ['sessions' => 0, 'reports' => 0, 'accounts_created' => 0, 'without_account' => 0];

        try {
            if ($schedules !== [] && ! self::sendsProctors($schedules[0])) {
                throw new MetabaseSyncException('Question jadwal belum mengirim kolom pengawas_penugasan atau pengawas_bap.');
            }

            $schedules = collect($schedules)->where('status', 'APPROVED')->keyBy('id_jadwal');
            $mappings = ApiAssessmentSessionMapping::query()
                ->with('assessmentSession')
                ->where('provider_id', $provider->id)
                ->whereIn('external_id', $schedules->keys()->map(strval(...))->all())
                ->get();

            foreach ($mappings as $mapping) {
                $proctorColumns = array_intersect_key($schedules[$mapping->external_id], array_flip(self::PROCTOR_COLUMNS));
                $mapping->update(['payload' => [...($mapping->payload ?? []), ...$proctorColumns]]);
            }

            foreach ($mappings->whereNotNull('assessmentSession')->unique('assessment_session_id') as $mapping) {
                $previousAttendance = self::reportedAttendance($mapping->assessmentSession);
                $result['reports'] += (int) $this->storeReport($mapping->assessmentSession, $schedules[$mapping->external_id]);
                $this->refreshAttendance($mapping->assessmentSession, $previousAttendance);
                $proctors = self::mergedProctors($this->storedPayloads($provider, $mapping->assessmentSession));

                if ($proctors->isEmpty()) {
                    continue;
                }

                $proctors = $this->withPersonalData($provider, $this->identifyProctors($proctors));

                $accounts = DB::transaction(fn (): array => $this->syncMembers($provider, $mapping->assessmentSession, RoleName::Pengawas, $proctors));
                $result['sessions']++;
                $result['accounts_created'] += $accounts['created'];
                $result['without_account'] += $accounts['missing'];
            }
        } catch (Throwable $exception) {
            $this->failLog($syncLog, $exception);

            throw $exception;
        }

        $syncLog->update([
            'status' => 'success',
            'sessions_synced' => $result['sessions'],
            'message' => "Pengawas diperbarui di {$result['sessions']} kegiatan, BAP di {$result['reports']} kegiatan.",
            'finished_at' => now(),
        ]);

        return $result;
    }

    /**
     * Pengawas yang ditugaskan di PPSDM, atau yang tertulis di BAP jika penugasannya kosong. Setiap orang dikirim sebagai "id|email|nama" dan dipisahkan ";;";
     * id dan email kosong jika namanya tidak cocok dengan tepat satu akun pengawas. Teks tanpa id bisa
     * berisi beberapa nama sekaligus, jadi dipecah menjadi satu baris per orang.
     *
     * @param  array<string, scalar|null>  $schedule
     * @return Collection<string, array<string, scalar|null>> per ID pengguna Metabase
     */
    public static function reportedProctors(array $schedule): Collection
    {
        [$matched, $unmatched] = Str::of(filled($schedule['pengawas_penugasan'] ?? null) ? (string) $schedule['pengawas_penugasan'] : (string) ($schedule['pengawas_bap'] ?? ''))
            ->explode(';;')
            ->map(static fn (string $entry): array => array_map(trim(...), explode('|', $entry, 3)))
            ->filter(static fn (array $entry): bool => filled($entry[2] ?? null))
            ->partition(static fn (array $entry): bool => $entry[0] !== '');

        $proctors = $matched->mapWithKeys(static fn (array $entry): array => [$entry[0] => ['nama' => $entry[2], 'email' => $entry[1]]]);
        $matchedNames = $proctors->map(static fn (array $proctor): string => ProctorNames::normalize($proctor['nama']));

        return $proctors->union($unmatched
            ->flatMap(static fn (array $entry): array => ProctorNames::split($entry[2]))
            ->reject(static fn (string $name): bool => $matchedNames->contains(ProctorNames::normalize($name)))
            ->mapWithKeys(static fn (string $name): array => [
                self::UNMATCHED_PROCTOR_PREFIX.md5(ProctorNames::normalize($name)) => ['nama' => $name, 'email' => null],
            ]));
    }

    /**
     * @param  array<string, scalar|null>  $schedule
     */
    public static function sendsProctors(array $schedule): bool
    {
        return array_key_exists('pengawas_penugasan', $schedule) || array_key_exists('pengawas_bap', $schedule);
    }

    /**
     * Pengawas seluruh sesi dalam kegiatan jadwal ini, termasuk sesi yang sudah tersimpan sebelumnya.
     *
     * @param  array<string, scalar|null>  $schedule
     * @return Collection<array-key, array<string, scalar|null>>
     */
    private function activityProctors(ApiProvider $provider, array $schedule): Collection
    {
        $session = $this->sessionFor($provider, $schedule);
        $payloads = $session === null ? collect() : $this->storedPayloads($provider, $session);

        return self::mergedProctors($payloads->put((string) $schedule['id_jadwal'], $schedule));
    }

    /**
     * Nama dari BAP hanya dipakai jika tidak ada satu sesi pun yang punya penugasan.
     *
     * @param  Collection<array-key, array<string, scalar|null>>  $schedules
     * @return Collection<array-key, array<string, scalar|null>>
     */
    private static function mergedProctors(Collection $schedules): Collection
    {
        return self::reportedProctors(collect(self::PROCTOR_COLUMNS)
            ->mapWithKeys(static fn (string $column): array => [$column => $schedules->pluck($column)->filter()->unique()->implode(';;')])
            ->all());
    }

    /**
     * @return Collection<array-key, array<string, scalar|null>> baris jadwal terakhir per ID jadwal, tanpa yang batal
     */
    private function storedPayloads(ApiProvider $provider, AssessmentSession $session): Collection
    {
        return ApiAssessmentSessionMapping::query()
            ->where('provider_id', $provider->id)
            ->where('assessment_session_id', $session->id)
            ->where('external_status', '!=', self::CANCELED)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (ApiAssessmentSessionMapping $mapping): array => [$mapping->external_id => $mapping->payload ?? []]);
    }

    /**
     * Kegiatan tempat jadwal ini tersimpan, atau kegiatan sesi lain dengan id_kegiatan yang sama. Skemanya
     * harus sama karena skema menentukan kuesioner yang dipakai.
     *
     * @param  array<string, scalar|null>  $schedule
     */
    private function sessionFor(ApiProvider $provider, array $schedule): ?AssessmentSession
    {
        $mappings = ApiAssessmentSessionMapping::query()->with('assessmentSession')->where('provider_id', $provider->id);
        $session = (clone $mappings)->where('external_id', (string) $schedule['id_jadwal'])->first()?->assessmentSession;

        if ($session !== null || blank($schedule['id_kegiatan'] ?? null)) {
            return $session;
        }

        return $mappings
            ->where('external_group_id', (string) $schedule['id_kegiatan'])
            ->whereRelation('assessmentSession', 'exam_scheme', $schedule['kode_skema'] ?? null)
            ->orderBy('id')
            ->first()
            ?->assessmentSession;
    }

    /**
     * Mengganti nama yang hanya diketik di BAP dengan akun PPSDM-nya. Nama yang tidak cocok dengan tepat
     * satu akun pengawas dibiarkan apa adanya.
     *
     * @param  Collection<array-key, array<string, scalar|null>>  $proctors
     * @return Collection<array-key, array<string, scalar|null>>
     */
    private function identifyProctors(Collection $proctors): Collection
    {
        $isUnmatched = static fn (mixed $proctor, int|string $id): bool => str_starts_with((string) $id, self::UNMATCHED_PROCTOR_PREFIX);

        if (! $proctors->contains($isUnmatched) || ! $this->client->isProctorDirectoryConfigured()) {
            return $proctors;
        }

        $directory = $this->proctorDirectory();
        $names = array_map(static fn (array $proctor): string => (string) $proctor['nama'], $directory);
        $identified = $proctors->reject($isUnmatched);

        foreach ($proctors->filter($isUnmatched) as $id => $proctor) {
            $accountId = ProctorNames::match((string) $proctor['nama'], $names);

            if ($accountId === null) {
                $identified->put($id, $proctor);
            } elseif (! $identified->has($accountId)) {
                $identified->put($accountId, $directory[$accountId]);
            }
        }

        return $identified;
    }

    /**
     * Question jadwal hanya mengirim ID, nama, dan email pengawas. NIK, NIP, dan nomor ujiannya diambil dari
     * question pengguna, satu request per orang dan paling sering sekali sehari selama profilnya belum lengkap.
     *
     * @param  Collection<array-key, array<string, scalar|null>>  $proctors
     * @return Collection<array-key, array<string, scalar|null>>
     */
    private function withPersonalData(ApiProvider $provider, Collection $proctors): Collection
    {
        if ($proctors->isEmpty() || ! $this->client->isConfigured()) {
            return $proctors;
        }

        $completeIds = ApiUserMapping::query()
            ->where('provider_id', $provider->id)
            ->whereIn('external_id', $proctors->keys()->map(strval(...))->all())
            ->whereHas('user.participantProfile', fn (Builder $profile): Builder => $profile
                ->whereNotNull('exam_number')
                ->where(fn (Builder $identity): Builder => $identity->whereNotNull('nik')->orWhereNotNull('nip')))
            ->pluck('external_id')
            ->all();

        foreach ($proctors as $id => $proctor) {
            $cacheKey = 'metabase.proctor-data-checked.'.$id;

            if (! ctype_digit((string) $id) || in_array((string) $id, $completeIds, true) || Cache::has($cacheKey)) {
                continue;
            }

            try {
                $user = $this->client->fetchUser((string) $id);
            } catch (MetabaseRequestException) {
                // Pengawas tetap disimpan tanpa data diri; sisanya dicoba lagi pada penarikan berikutnya.
                break;
            }

            Cache::put($cacheKey, true, now()->addDay());
            $proctors->put($id, [
                ...$proctor,
                ...Arr::only($user ?? [], self::PERSONAL_COLUMNS),
                'instansi' => $user['institution'] ?? null,
            ]);
        }

        return $proctors;
    }

    /**
     * @return array<array-key, array{nama: string, email: string|null}> per ID pengguna Metabase
     */
    private function proctorDirectory(): array
    {
        return Cache::remember(self::PROCTOR_DIRECTORY_CACHE_KEY, now()->addHour(), fn (): array => collect($this->client->fetchProctors())
            ->filter(static fn (array $proctor): bool => filled($proctor['id_pengawas'] ?? null) && filled($proctor['nama'] ?? null))
            ->mapWithKeys(static fn (array $proctor): array => [(string) $proctor['id_pengawas'] => [
                'nama' => trim((string) $proctor['nama']),
                'email' => $proctor['email'] ?? null,
            ]])
            ->all());
    }

    private function provider(): ApiProvider
    {
        return ApiProvider::query()->firstOrCreate(
            ['code' => MetabaseClient::PROVIDER_CODE],
            ['name' => Str::headline(MetabaseClient::PROVIDER_CODE)],
        );
    }

    private function startLog(ApiProvider $provider, ?int $triggeredBy): ApiSyncLog
    {
        return ApiSyncLog::query()->create([
            'provider_id' => $provider->id,
            'status' => 'running',
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
        ]);
    }

    private function failLog(ApiSyncLog $syncLog, Throwable $exception): void
    {
        $syncLog->update([
            'status' => 'failed',
            // Pesan exception database memuat nilai kolom, jadi hanya pesan milik sendiri yang dicatat.
            'message' => $exception instanceof MetabaseSyncException || $exception instanceof MetabaseRequestException
                ? $exception->getMessage()
                : 'Kegagalan internal: '.class_basename($exception),
            'finished_at' => now(),
        ]);
    }

    /**
     * @param  array<string, scalar|null>  $schedule
     */
    private function validate(array $schedule): void
    {
        $scheduleId = (string) ($schedule['id_jadwal'] ?? '');

        if (($reason = $this->rejectionReason($schedule, isset($this->storedSchedules([$scheduleId])[$scheduleId]))) !== null) {
            throw new MetabaseSyncException($reason.'.');
        }

        $validator = Validator::make($schedule, [
            'id_jadwal' => ['required', 'regex:/^[0-9]+$/', 'max:100'],
            'mulai' => ['nullable', 'date'],
            'selesai' => ['nullable', 'date', 'after_or_equal:mulai'],
            'peserta_terdaftar' => ['nullable', 'integer', 'min:0'],
            'hadir_per_kegiatan' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($validator->fails()) {
            throw new MetabaseSyncException('Data jadwal tidak valid pada kolom: '.implode(', ', $validator->errors()->keys()).'.');
        }
    }

    /**
     * @param  array<string, scalar|null>  $schedule
     * @return Collection<string, array<string, scalar|null>> per ID pengguna Metabase
     */
    private function fetchParticipants(array $schedule): Collection
    {
        $participants = collect($this->client->fetchScheduleParticipants((string) $schedule['id_jadwal']))
            ->filter(static fn (array $participant): bool => filled($participant['id_pengguna'] ?? null))
            ->keyBy(static fn (array $participant): string => (string) $participant['id_pengguna']);

        // Daftar kosong yang tidak wajar tidak boleh menghapus peserta yang sudah tersimpan.
        if ($participants->isEmpty() && (int) ($schedule['peserta_terdaftar'] ?? 0) > 0) {
            throw new MetabaseSyncException('Metabase mencatat '.$schedule['peserta_terdaftar'].' peserta, tetapi daftar pesertanya kosong.');
        }

        return $participants;
    }

    /**
     * @param  array<string, scalar|null>  $schedule
     * @param  Collection<string, array<string, scalar|null>>|null  $participants  null jika jadwal batal
     * @param  Collection<array-key, array<string, scalar|null>>  $proctors
     * @return array{session: AssessmentSession, created: bool, participants: int, accounts_created: int, without_account: int}
     */
    private function store(ApiProvider $provider, array $schedule, ?Collection $participants, Collection $proctors): array
    {
        $mapping = ApiAssessmentSessionMapping::query()->firstOrNew([
            'provider_id' => $provider->id,
            'external_id' => (string) $schedule['id_jadwal'],
        ]);
        $session = $this->sessionFor($provider, $schedule) ?? new AssessmentSession;
        $isNew = ! $session->exists;
        $slot = $mapping->slot;
        $accounts = ['created' => 0, 'missing' => 0];
        $previousEnd = $isNew ? null : ($session->slots()->where('is_cancelled', false)->max('ends_at') ?? $mapping->payload['selesai'] ?? null);

        if ($participants === null) {
            $slot?->update(['is_cancelled' => true]);
            $this->applySlots($session, $schedule, $previousEnd);
        } else {
            $session->fill($this->sessionAttributes($schedule, $mapping, $session))->save();
            $slot ??= new AssessmentSessionSlot;
            $slot->fill([
                'assessment_session_id' => $session->id,
                'name' => Str::limit((string) ($schedule['nama_sesi'] ?? ''), 252) ?: null,
                'starts_at' => $schedule['mulai'],
                'ends_at' => $schedule['selesai'],
                'registered_participants' => $schedule['peserta_terdaftar'] ?? null,
                'capacity' => is_numeric($schedule['kuota'] ?? null) ? max(0, (int) $schedule['kuota']) : null,
                'is_cancelled' => false,
            ])->save();
            $this->applySlots($session, $schedule, $previousEnd);
            $previousAttendance = self::reportedAttendance($session);
            $this->storeReport($session, $schedule);
            $accounts = $this->syncMembers($provider, $session, RoleName::Peserta, $participants, $slot);
            $this->refreshAttendance($session, $previousAttendance);
            $organizer = $this->organizerAccount($schedule);

            if ($organizer !== null) {
                $organizerAccounts = $this->syncMembers($provider, $session, RoleName::Pelaksana, $organizer);
                $accounts['created'] += $organizerAccounts['created'];
                $accounts['missing'] += $organizerAccounts['missing'];
            }

            // Penugasan dan BAP yang belum diisi tidak menghapus pengawas yang sudah tercatat.
            if ($proctors->isNotEmpty()) {
                $proctorAccounts = $this->syncMembers($provider, $session, RoleName::Pengawas, $proctors);
                $accounts['created'] += $proctorAccounts['created'];
                $accounts['missing'] += $proctorAccounts['missing'];
            }
        }

        $mapping->fill([
            'assessment_session_id' => $session->id,
            'assessment_session_slot_id' => $slot?->id,
            'external_group_id' => ($schedule['id_kegiatan'] ?? null) ?: null,
            'external_status' => $schedule['status'],
            'payload' => $schedule,
            'last_synced_at' => now(),
        ])->save();

        return ['session' => $session, 'created' => $isNew, 'participants' => $participants?->count() ?? 0, 'accounts_created' => $accounts['created'], 'without_account' => $accounts['missing']];
    }

    /**
     * Menghitung waktu dan jumlah peserta kegiatan dari sesi-sesinya. Kegiatan batal hanya jika semua sesinya batal.
     *
     * @param  array<string, scalar|null>  $schedule
     */
    private function applySlots(AssessmentSession $session, array $schedule, ?string $previousEnd): void
    {
        $slots = $session->slots()->get();
        $activeSlots = $slots->where('is_cancelled', false);

        if ($activeSlots->isEmpty()) {
            $session->update(['status' => 'cancelled']);

            return;
        }

        $end = $activeSlots->max('ends_at');
        $attributes = [
            'starts_at' => $activeSlots->min('starts_at'),
            'registered_participants' => $activeSlots->whereNotNull('registered_participants')->isEmpty() ? null : $activeSlots->sum('registered_participants'),
        ];

        // Waktu selesai yang diperpanjang admin bertahan selama jadwal di Metabase tidak berubah.
        if ($previousEnd === null || ! $end?->equalTo(Carbon::parse($previousEnd))) {
            $attributes['ends_at'] = $end;
        }

        // Kehadiran di Metabase tercatat per kegiatan, jadi baru sebanding setelah semua sesinya tersimpan.
        if ($session->present_participants === null && $slots->count() >= (int) ($schedule['jumlah_sesi'] ?? 1) && filled($schedule['hadir_per_kegiatan'] ?? null)) {
            $attributes['present_participants'] = (int) $schedule['hadir_per_kegiatan'];
        }

        $session->update($attributes);
    }

    /**
     * @param  array<string, scalar|null>  $schedule
     * @return array<string, mixed>
     */
    private function sessionAttributes(array $schedule, ApiAssessmentSessionMapping $mapping, AssessmentSession $session): array
    {
        $scheme = ExamScheme::from((string) $schedule['kode_skema']);
        $levelId = QuestionnaireLevel::query()->where('code', $scheme->levelCode())->value('id');
        $typeId = QuestionnaireType::query()->where('code', self::QUESTIONNAIRE_TYPE_CODE)->value('id');

        if ($levelId === null || $typeId === null) {
            throw new MetabaseSyncException('Level atau jenis kuesioner untuk skema ini belum ada di master data.');
        }

        $attributes = [
            'questionnaire_type_id' => $typeId,
            'questionnaire_level_id' => $levelId,
            'exam_scheme' => $scheme->value,
            'name' => Str::limit((string) (($schedule['penyelenggara'] ?? null) ?: $schedule['nama_sesi']), 252),
            'delivery_mode' => $schedule['jenis_tuk'],
            'location' => Str::limit(collect([$schedule['nama_tuk'] ?? null, $schedule['alamat_tuk'] ?? null])->filter()->unique()->implode(', '), 252) ?: null,
        ];

        if (! $session->exists || ($mapping->external_status === self::CANCELED && $session->status === 'cancelled')) {
            $attributes['status'] = 'open';
        }

        return $attributes;
    }

    /**
     * Menyimpan BAP di samping data jadwal. BAP yang belum diisi atau kolom yang tidak dikirim tidak
     * menghapus isi yang sudah tersimpan.
     *
     * @param  array<string, scalar|null>  $schedule
     */
    private function storeReport(AssessmentSession $session, array $schedule): bool
    {
        if (blank($schedule['bap_id'] ?? null) && blank($schedule['hadir_per_kegiatan'] ?? null) && blank($schedule['pengawas_bap'] ?? null)) {
            return false;
        }

        $attributes = [];

        foreach (self::REPORT_COLUMNS as $source => $column) {
            if (array_key_exists($source, $schedule)) {
                $attributes[$column] = self::reportValue($column, $schedule[$source]);
            }
        }

        if (array_key_exists('pengawas_bap', $schedule)) {
            $attributes['proctor_names'] = self::reportedProctors(['pengawas_bap' => $schedule['pengawas_bap']])->pluck('nama')->implode(', ') ?: null;
        }

        $attributes['source_count'] = max(1, (int) ($attributes['source_count'] ?? 1));
        $session->report()->firstOrNew()->fill($attributes)->save();

        return true;
    }

    /**
     * Kehadiran yang berasal dari BAP mengikuti revisi BAP dan hasil ujian; hasil verifikasi admin atau
     * pengawas, serta angka lain yang bukan dari BAP, tidak disentuh.
     *
     * @param  list<int|null>  $previousFigures  hasil reportedAttendance() sebelum penarikan ini
     */
    private function refreshAttendance(AssessmentSession $session, array $previousFigures): void
    {
        $attended = $session->report()->first()?->actualAttended();
        // Angka 0 tanpa pencatat berasal dari penarikan lama yang menganggap semua peserta tanpa skor absen.
        $isFromReport = $session->present_participants !== null
            && in_array($session->present_participants, [0, ...$previousFigures, ...self::reportedAttendance($session)], true);

        if ($attended !== null && $isFromReport && $session->attendance_recorded_by === null) {
            $session->update(['present_participants' => $attended]);
        }
    }

    /**
     * @return list<int|null> jumlah hadir yang tertulis di BAP dan jumlah setelah dikoreksi hasil ujian
     */
    private static function reportedAttendance(AssessmentSession $session): array
    {
        $report = $session->report()->first();

        return [$report?->attended, $report?->actualAttended()];
    }

    /**
     * Keterangan BAP ditulis sebagai HTML; pergantian barisnya dipertahankan tanpa tag.
     */
    private static function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags((string) preg_replace('/\s*<(?:br|hr)\s*\/?>\s*|\s*<\/(?:p|div|li)>\s*/i', "\n", $html)));

        return trim((string) preg_replace(['/[ \t]+/', '/\s*\n\s*\n\s*/'], [' ', "\n\n"], str_replace("\r", '', $text)));
    }

    private static function reportValue(string $column, mixed $value): string|int|null
    {
        if (blank($value)) {
            return null;
        }

        return match ($column) {
            'external_id' => (string) $value,
            'notes', 'location' => self::plainText((string) $value) ?: null,
            'starts_at', 'ends_at', 'reported_at' => strtotime((string) $value) !== false ? Carbon::parse((string) $value)->toDateTimeString() : null,
            'highest_score', 'lowest_score' => is_numeric($value) ? (int) $value : null,
            default => is_numeric($value) && $value >= 0 ? (int) round((float) $value) : null,
        };
    }

    /**
     * Akun lembaga pembuat jadwal di PPSDM, dalam bentuk baris peserta.
     *
     * @param  array<string, scalar|null>  $schedule
     * @return Collection<string, array<string, scalar|null>>|null null jika question belum mengirim akunnya
     */
    private function organizerAccount(array $schedule): ?Collection
    {
        if (! array_key_exists('id_akun_penyelenggara', $schedule)) {
            return null;
        }

        if (blank($schedule['id_akun_penyelenggara'])) {
            return collect();
        }

        return collect([(string) $schedule['id_akun_penyelenggara'] => [
            'id_pengguna' => $schedule['id_akun_penyelenggara'],
            'nama' => ($schedule['nama_akun_penyelenggara'] ?? null) ?: ($schedule['penyelenggara'] ?? null),
            'email' => $schedule['email_akun_penyelenggara'] ?? null,
            'instansi' => $schedule['penyelenggara'] ?? null,
        ]]);
    }

    /**
     * Setiap orang dibuatkan atau dihubungkan ke akun portal. Yang akunnya tidak dapat dibuat tetap
     * tercatat di daftar. Orang yang ditambahkan manual tidak pernah dihapus.
     *
     * @param  Collection<string, array<string, scalar|null>>  $people  per ID pengguna Metabase
     * @param  AssessmentSessionSlot|null  $slot  sesi yang diikuti; null untuk petugas yang bertugas di seluruh kegiatan
     * @return array{created: int, missing: int}
     */
    private function syncMembers(ApiProvider $provider, AssessmentSession $session, RoleName $role, Collection $people, ?AssessmentSessionSlot $slot = null): array
    {
        $members = $session->sessionMembers()->where('role', $role->value)->get();
        $keptIds = [];
        $accounts = ['created' => 0, 'missing' => 0];

        foreach ($people as $externalId => $person) {
            $externalId = (string) $externalId;
            $email = Str::lower(trim((string) ($person['email'] ?? ''))) ?: null;
            $identityNumber = trim((string) ($person['nip'] ?? '')) ?: (trim((string) ($person['nik'] ?? '')) ?: null);
            $account = str_starts_with($externalId, self::UNMATCHED_PROCTOR_PREFIX)
                ? ['user' => $this->proctorAccountByName((string) $person['nama']), 'created' => false]
                : $this->userSync->ensureRespondent($provider, [
                    'id' => $externalId,
                    'name' => $person['nama'] ?? null,
                    'email' => $email,
                    ...Arr::only($person, self::PERSONAL_COLUMNS),
                    'exam_number' => $person['exam_number'] ?? $person['nomor_ujian'] ?? null,
                    'institution' => $person['instansi'] ?? null,
                ], $role);
            $userId = $account['user']?->id;
            $accounts['created'] += (int) $account['created'];

            $name = ProctorNames::normalize($person['nama'] ?? null);

            $member = $members->firstWhere('external_id', $externalId)
                ?? $members->first(static fn (AssessmentSessionMember $member): bool => ($member->external_id === null || str_starts_with($member->external_id, self::UNMATCHED_PROCTOR_PREFIX))
                    && (($userId !== null && (int) $member->user_id === $userId)
                        || ($email !== null && Str::lower((string) $member->email) === $email)
                        || ($identityNumber !== null && $member->identity_number === $identityNumber)
                        || ($role === RoleName::Pengawas && $name !== '' && ProctorNames::normalize($member->full_name) === $name)))
                ?? new AssessmentSessionMember(['assessment_session_id' => $session->id, 'role' => $role->value]);
            $isUserListed = $members->contains(static fn (AssessmentSessionMember $other): bool => $other->isNot($member) && (int) $other->user_id === $userId);

            $member->fill([
                'assessment_session_slot_id' => $slot?->id,
                'external_id' => $externalId,
                'user_id' => $member->user_id ?? ($isUserListed ? null : $userId),
                'full_name' => Str::limit(trim((string) ($person['nama'] ?? '')), 252) ?: $member->full_name,
                'email' => $email ?? $member->email,
                'identity_number' => $identityNumber ?? $member->identity_number,
                ...self::examResult($person),
            ])->save();
            $accounts['missing'] += (int) ($member->user_id === null);
            $keptIds[] = $member->id;

            if (! $members->contains($member)) {
                $members->push($member);
            }
        }

        $session->sessionMembers()
            ->where('role', $role->value)
            ->whereNotNull('external_id')
            ->whereNull('attendance_status')
            ->whereNotIn('id', $keptIds)
            ->when($slot !== null, fn (Builder $members): Builder => $members
                ->where(fn (Builder $query): Builder => $query->whereNull('assessment_session_slot_id')->orWhere('assessment_session_slot_id', $slot->id)))
            ->delete();

        return $accounts;
    }

    /**
     * Hasil ujian peserta. Kolom yang tidak dikirim question tidak mengubah isi yang tersimpan.
     *
     * @param  array<string, scalar|null>  $person
     * @return array<string, scalar|null>
     */
    private static function examResult(array $person): array
    {
        $text = static fn (string $column, int $length): ?string => Str::limit(trim((string) $person[$column]), $length, '') ?: null;
        $result = [];

        foreach (['nomor_ujian' => ['exam_number', 60], 'nomor_sertifikat' => ['certificate_number', 100]] as $source => [$column, $length]) {
            if (array_key_exists($source, $person)) {
                $result[$column] = $text($source, $length);
            }
        }

        if (array_key_exists('nilai_ujian', $person)) {
            $result['exam_score'] = self::examScore($person['nilai_ujian']);
        }

        if (array_key_exists('hasil_ujian', $person)) {
            $outcome = $text('hasil_ujian', 30);
            $result['exam_result'] = $outcome === null ? null : Str::upper($outcome);
        }

        if (array_key_exists('hasil_dipublikasi', $person)) {
            $result['is_exam_result_published'] = blank($person['hasil_dipublikasi']) ? null : (bool) (int) $person['hasil_dipublikasi'];
        }

        return $result;
    }

    /**
     * PPSDM menyimpan nilai sebagai teks: angka biasa atau JSON.
     */
    private static function examScore(mixed $value): ?float
    {
        $decoded = is_string($value) ? json_decode($value, true) ?? $value : $value;

        if (is_array($decoded)) {
            $decoded = collect(['score', 'nilai', 'skor'])->map(static fn (string $key): mixed => $decoded[$key] ?? null)->first(static fn (mixed $score): bool => is_numeric($score));
        }

        $score = is_string($decoded) ? str_replace(',', '.', trim($decoded)) : $decoded;

        return is_numeric($score) && $score >= 0 && $score < 10000 ? (float) $score : null;
    }

    /**
     * Akun pengawas yang namanya sama persis. Nama panggilan satu kata tidak dicocokkan karena akun
     * yang salah akan mendapat akses ke kuesioner jadwal ini.
     */
    private function proctorAccountByName(string $name): ?User
    {
        $name = ProctorNames::normalize($name);

        if (! str_contains($name, ' ')) {
            return null;
        }

        $users = User::query()
            ->whereRelation('roles', 'name', RoleName::Pengawas->value)
            ->where('account_status', 'approved')
            ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
            ->limit(2)
            ->get();

        return $users->count() === 1 && ! $users->first()->hasAdminRole() ? $users->first() : null;
    }
}
