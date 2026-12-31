<?php

declare(strict_types=1);

namespace App\Integrations\Metabase\Services;

use App\Integrations\AssessmentSessions\Models\ApiAssessmentSessionMapping;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Monitoring\Models\ApiRequestLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Menarik jadwal beserta orang-orangnya tanpa dipilih admin. Hanya jadwal baru dan yang datanya sudah
 * usang yang diminta, jadi aman dijalankan berulang dan melanjutkan sendiri setelah Metabase pulih.
 */
class MetabaseSchedulePullService
{
    /** Pendaftar masih bisa berubah menjelang ujian, jadi jadwal terdekat disegarkan lebih sering. */
    private const NEAR_EXAM_DAYS = 2;

    private const NEAR_EXAM_FRESH_HOURS = 6;

    private const MAX_CONSECUTIVE_FAILURES = 3;

    /** Selama ini setelah gagal, Metabase dianggap masih down agar pengunjung tidak menunggu sia-sia. */
    private const FAILURE_COOLDOWN_MINUTES = 10;

    public function __construct(
        private readonly MetabaseClient $client,
        private readonly MetabaseScheduleSyncService $scheduleSync,
    ) {}

    /**
     * @param  int|null  $maxSeconds  berhenti memulai jadwal berikutnya setelah selama ini
     * @param  string|null  $firstScheme  kode skema yang didahulukan
     * @return array{saved: int, failed: int, remaining: int}
     *
     * @throws MetabaseRequestException jika Metabase tidak bisa diakses
     */
    public function pull(CarbonInterface $from, CarbonInterface $until, ?int $maxSeconds = null, ?string $firstScheme = null, ?int $triggeredBy = null): array
    {
        $startedAt = microtime(true);
        $schedules = $this->outdated(collect($this->client->fetchSchedules($from->toDateString(), $until->toDateString())))
            ->sortBy(static fn (array $schedule): array => [(int) (($schedule['kode_skema'] ?? null) !== $firstScheme), (string) $schedule['mulai']])
            ->values();
        $result = ['saved' => 0, 'failed' => 0, 'remaining' => $schedules->count()];
        $consecutiveFailures = 0;

        foreach ($schedules as $schedule) {
            if ($maxSeconds !== null && microtime(true) - $startedAt >= $maxSeconds) {
                break;
            }

            $result['remaining']--;

            try {
                $this->scheduleSync->save($schedule, $triggeredBy);
                $result['saved']++;
                $consecutiveFailures = 0;
            } catch (MetabaseRequestException $exception) {
                $result['failed']++;
                $result['remaining']++;

                if (++$consecutiveFailures >= self::MAX_CONSECUTIVE_FAILURES) {
                    throw $exception;
                }
            } catch (MetabaseSyncException) {
                // Data satu jadwal bermasalah; alasannya sudah tercatat di log sync.
                $result['failed']++;
            } catch (Throwable $exception) {
                report($exception);
                $result['failed']++;
            }
        }

        return $result;
    }

    public function isRecentlyUnreachable(): bool
    {
        $latest = $this->requests()->latest('id')->first();

        return $latest !== null
            && $latest->outcome === 'failed'
            && ($latest->status_code === null || $latest->status_code >= 500)
            && $latest->requested_at->greaterThan(now()->subMinutes(self::FAILURE_COOLDOWN_MINUTES));
    }

    /**
     * Satu kalimat untuk admin tentang keadaan koneksi terakhir.
     */
    public function connectionSummary(): string
    {
        $latest = $this->requests()->latest('id')->first();

        if ($latest === null) {
            return 'Metabase belum pernah dihubungi.';
        }

        if ($latest->outcome === 'success') {
            return 'Metabase aktif, terakhir dihubungi '.$latest->requested_at->diffForHumans().'.';
        }

        $lastSuccess = $this->requests()->where('outcome', 'success')->latest('id')->first();

        return 'Metabase gagal dihubungi '.$latest->requested_at->diffForHumans()
            .($lastSuccess !== null ? '; terakhir berhasil '.$lastSuccess->requested_at->diffForHumans().'.' : '.')
            .(config('integrations.metabase.auto_sync') ? ' Sistem mencoba lagi otomatis setiap jam.' : '');
    }

    /**
     * @param  Collection<int, array<string, scalar|null>>  $schedules
     * @return Collection<int, array<string, scalar|null>>
     */
    private function outdated(Collection $schedules): Collection
    {
        $stored = ApiAssessmentSessionMapping::query()
            ->whereRelation('provider', 'code', MetabaseClient::PROVIDER_CODE)
            ->whereIn('external_id', $schedules->pluck('id_jadwal')->map(strval(...))->all())
            ->get()
            ->keyBy('external_id');

        return $schedules->filter(function (array $schedule) use ($stored): bool {
            $mapping = $stored->get((string) $schedule['id_jadwal']);

            if ($this->scheduleSync->rejectionReason($schedule, $mapping !== null) !== null) {
                return false;
            }

            return $mapping === null || $mapping->external_status !== $schedule['status'] || self::isOutdated($schedule, $mapping->last_synced_at);
        });
    }

    /**
     * Setelah ujian selesai daftar orangnya tidak berubah lagi, jadi cukup sekali ditarik sesudahnya.
     *
     * @param  array<string, scalar|null>  $schedule
     */
    private static function isOutdated(array $schedule, ?CarbonInterface $syncedAt): bool
    {
        if ($syncedAt === null) {
            return true;
        }

        // Jadwal batal tidak punya daftar orang yang perlu disegarkan.
        if ($schedule['status'] !== 'APPROVED') {
            return false;
        }

        $endsAt = Carbon::parse((string) $schedule['selesai']);

        if ($endsAt->isPast()) {
            return $syncedAt->lessThan($endsAt);
        }

        return Carbon::parse((string) $schedule['mulai'])->lessThanOrEqualTo(today()->addDays(self::NEAR_EXAM_DAYS)->endOfDay())
            ? $syncedAt->lessThan(now()->subHours(self::NEAR_EXAM_FRESH_HOURS))
            : $syncedAt->lessThan(today());
    }

    /**
     * @return Builder<ApiRequestLog>
     */
    private function requests(): Builder
    {
        return ApiRequestLog::query()->whereRelation('provider', 'code', MetabaseClient::PROVIDER_CODE);
    }
}
