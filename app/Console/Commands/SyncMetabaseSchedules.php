<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Services\MetabaseSchedulePullService;
use App\Models\ExamSyncRequest;
use App\Services\ExamSyncRequestService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('metabase:sync-schedules')]
#[Description('Menarik jadwal dan peserta ujian 7 hari terakhir sampai 14 hari ke depan, lalu mencocokkan pengajuan sync')]
class SyncMetabaseSchedules extends Command
{
    private const UPCOMING_DAYS = 14;

    /** Mengejar jadwal yang terlewat saat Metabase down selama hari ujian. */
    private const PAST_DAYS = 7;

    public function handle(MetabaseSchedulePullService $pullService, ExamSyncRequestService $requestService): int
    {
        $from = today()->subDays(self::PAST_DAYS);
        $until = today()->addDays(self::UPCOMING_DAYS);
        $results = [];

        try {
            $result = $pullService->pull($from, $until);
            $this->info("{$result['saved']} jadwal disimpan, {$result['failed']} gagal.");
            $mainResult = self::resultOf($result);

            foreach ($this->olderDates($from) as $date) {
                $results[$date] = self::resultOf($pullService->pull(Carbon::parse($date), Carbon::parse($date)));
            }
        } catch (MetabaseRequestException $exception) {
            $this->error($exception->getMessage());
            $failure = $exception;
            $mainResult ??= ExamSyncRequest::RESULT_UNREACHABLE;
        }

        // Tetap dicocokkan walau Metabase down: admin bisa saja sudah memasukkan jadwalnya sendiri.
        $matchedCount = 0;

        foreach (ExamSyncRequest::query()->pending()->with('user')->lazyById(100) as $request) {
            if ($requestService->match($request)) {
                $matchedCount++;

                continue;
            }

            $result = $request->exam_date->lessThan($from) ? ($results[$request->exam_date->toDateString()] ?? (isset($failure) ? ExamSyncRequest::RESULT_UNREACHABLE : null)) : $mainResult;

            if ($result !== null) {
                $request->update(['last_result' => $result, 'last_attempted_at' => now()]);
            }
        }

        $this->info("{$matchedCount} pengajuan terhubung.");

        return isset($failure) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Tanggal pengajuan di luar rentang rutin. Yang orangnya memang tidak ditemukan cukup dicek sekali sehari.
     *
     * @return list<string>
     */
    private function olderDates(Carbon $from): array
    {
        return ExamSyncRequest::query()->pending()
            ->whereDate('exam_date', '<', $from)
            ->where(fn ($query) => $query
                ->whereNull('last_result')
                ->orWhere('last_result', '!=', ExamSyncRequest::RESULT_NOT_FOUND)
                ->orWhere('last_attempted_at', '<', now()->subDay()))
            ->get(['exam_date'])
            ->map(static fn (ExamSyncRequest $request): string => $request->exam_date->toDateString())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array{saved: int, failed: int, remaining: int}  $result
     */
    private static function resultOf(array $result): string
    {
        return $result['remaining'] > 0 ? ExamSyncRequest::RESULT_PARTIAL : ExamSyncRequest::RESULT_NOT_FOUND;
    }
}
