<?php

declare(strict_types=1);

namespace App\Integrations\Metabase\Services;

use App\Integrations\AssessmentSessions\Models\ApiAssessmentSessionMapping;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\AssessmentSessionSlot;
use App\Support\RespondentType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menarik ulang satu kegiatan ujian beserta seluruh isinya: sesi, peserta dan hasil ujiannya, pengawas,
 * penyelenggara, serta BAP. Aturan penyimpanannya sama dengan halaman Jadwal dari Metabase.
 */
class MetabaseSessionRefreshService
{
    /** Question jadwal hanya bisa dicari per tanggal, jadi jadwal yang dipindah dicari di sekitar tanggal lamanya. */
    private const SEARCH_DAYS = 14;

    public function __construct(
        private readonly MetabaseClient $client,
        private readonly MetabaseScheduleSyncService $scheduleSync,
    ) {}

    /**
     * @return array{changes: list<string>, missing: int, without_account: int} missing: sesi yang tidak ditemukan lagi di Metabase
     */
    public function refresh(AssessmentSession $session, ?int $triggeredBy = null): array
    {
        $mappings = ApiAssessmentSessionMapping::query()
            ->whereRelation('provider', 'code', MetabaseClient::PROVIDER_CODE)
            ->where('assessment_session_id', $session->id)
            ->get();
        $storedIds = $mappings->pluck('external_id')->map(strval(...));

        if ($storedIds->isEmpty()) {
            throw new MetabaseSyncException('Ujian ini tidak berasal dari Metabase.');
        }

        $rows = $this->findSchedules($session, $storedIds);
        $found = $rows->only($storedIds->all());

        if ($found->isEmpty()) {
            throw new MetabaseSyncException('Jadwal ini tidak ditemukan di Metabase dalam '.self::SEARCH_DAYS.' hari sebelum atau sesudah tanggal ujiannya.');
        }

        $before = $this->snapshot($session);
        $schedules = $found->union($this->newSiblings($session, $rows, $mappings));
        $withoutAccount = 0;
        $savedCount = 0;

        foreach ($schedules as $schedule) {
            try {
                $withoutAccount += $this->scheduleSync->save($schedule, $triggeredBy)['without_account'];
                $savedCount++;
            } catch (MetabaseRequestException|MetabaseSyncException $exception) {
                if ($savedCount === 0) {
                    throw $exception;
                }

                throw new MetabaseSyncException("{$savedCount} dari {$schedules->count()} sesi sudah diperbarui, lalu berhenti: ".$exception->getMessage(), previous: $exception);
            }
        }

        return [
            'changes' => self::changes($before, $this->snapshot($session)),
            'missing' => $storedIds->count() - $found->count(),
            'without_account' => $withoutAccount,
        ];
    }

    /**
     * @param  Collection<int, string>  $storedIds
     * @return Collection<array-key, array<string, scalar|null>> per ID jadwal
     */
    private function findSchedules(AssessmentSession $session, Collection $storedIds): Collection
    {
        $startsAt = $session->starts_at ?? throw new MetabaseSyncException('Tanggal ujian ini kosong, jadi jadwalnya tidak bisa dicari di Metabase.');
        $endsAt = $session->ends_at ?? $startsAt;
        $rows = $this->fetch($startsAt, $endsAt);

        return $storedIds->diff($rows->keys()->map(strval(...)))->isEmpty()
            ? $rows
            : $this->fetch($startsAt->copy()->subDays(self::SEARCH_DAYS), $endsAt->copy()->addDays(self::SEARCH_DAYS))->union($rows);
    }

    /**
     * @return Collection<array-key, array<string, scalar|null>>
     */
    private function fetch(Carbon $from, Carbon $until): Collection
    {
        return collect($this->client->fetchSchedules($from->toDateString(), $until->toDateString()))->keyBy('id_jadwal');
    }

    /**
     * Sesi yang baru ditambahkan di PPSDM untuk kegiatan yang sama.
     *
     * @param  Collection<array-key, array<string, scalar|null>>  $rows
     * @param  Collection<int, ApiAssessmentSessionMapping>  $mappings
     * @return Collection<array-key, array<string, scalar|null>>
     */
    private function newSiblings(AssessmentSession $session, Collection $rows, Collection $mappings): Collection
    {
        $activityIds = $mappings->pluck('external_group_id')->filter()->map(strval(...));
        $siblings = $rows->filter(fn (array $row): bool => filled($row['id_kegiatan'] ?? null)
            && $activityIds->contains((string) $row['id_kegiatan'])
            && ($row['kode_skema'] ?? null) === $session->exam_scheme
            && $this->scheduleSync->rejectionReason($row, false) === null);

        return $siblings->except(array_keys($this->scheduleSync->storedSchedules($siblings->keys()->map(strval(...))->all())));
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    private function snapshot(AssessmentSession $session): array
    {
        $session = AssessmentSession::query()->withoutGlobalScopes()->with(['slots', 'report', 'sessionMembers'])->findOrFail($session->id);
        $only = static fn (?object $model, array $columns): array => $model === null ? [] : array_intersect_key($model->attributesToArray(), array_flip($columns));

        return [
            'data kegiatan' => $only($session, ['name', 'location', 'delivery_mode', 'exam_scheme', 'status', 'starts_at', 'ends_at', 'registered_participants', 'present_participants']),
            'sesi ujian' => $session->slots->mapWithKeys(static fn (AssessmentSessionSlot $slot): array => [
                $slot->id => $only($slot, ['name', 'starts_at', 'ends_at', 'registered_participants', 'capacity', 'is_cancelled']),
            ])->all(),
            'BAP' => array_diff_key($session->report?->attributesToArray() ?? [], array_flip(['created_at', 'updated_at'])),
            ...collect(RespondentType::LEVEL_ONE)->mapWithKeys(static fn (string $role): array => [
                strtolower(RespondentType::label($role)) => $session->sessionMembers->where('role', $role)
                    ->mapWithKeys(static fn (AssessmentSessionMember $member): array => [$member->id => $only($member, [
                        'assessment_session_slot_id', 'user_id', 'full_name', 'email', 'identity_number',
                        'exam_number', 'exam_score', 'exam_result', 'is_exam_result_published', 'certificate_number',
                    ])])->all(),
            ])->all(),
        ];
    }

    /**
     * @param  array<string, array<array-key, mixed>>  $before
     * @param  array<string, array<array-key, mixed>>  $after
     * @return list<string>
     */
    private static function changes(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $part => $current) {
            $previous = $before[$part];

            if ($current == $previous) {
                continue;
            }

            if (in_array($part, ['data kegiatan', 'BAP'], true)) {
                $changes[] = $part;

                continue;
            }

            $counts = array_filter([
                'baru' => count(array_diff_key($current, $previous)),
                'dihapus' => count(array_diff_key($previous, $current)),
                'diperbarui' => count(array_filter(array_intersect_key($current, $previous), static fn (array $row, int $id): bool => $row != $previous[$id], ARRAY_FILTER_USE_BOTH)),
            ]);
            $changes[] = $part.' ('.implode(', ', array_map(static fn (int $count, string $label): string => "{$count} {$label}", $counts, array_keys($counts))).')';
        }

        return $changes;
    }
}
