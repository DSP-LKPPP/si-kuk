<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAnswer;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Cache hasil laporan. Kiriman dan jadwal baru diperiksa paling cepat setiap lima menit, hanya saat
 * laporan dibuka, atau seketika lewat requireFresh(). Bila datanya ternyata tidak berubah, hasil lama
 * dipakai lagi tanpa dihitung ulang. Perubahan butir, kluster, dan level langsung berlaku.
 *
 * @phpstan-type Entry array{data: mixed, taken_at: int, expires_at: int, setup: string, source: string}
 */
final class ReportCache
{
    public const int FRESH_MINUTES = 5;

    private const int KEEP_MINUTES = 60;

    private const int WAIT_SECONDS = 15;

    private const string REQUIRED_SINCE = 'laporan.wajib_sejak';

    private const string TAKEN_AT = 'laporan.diambil_pada';

    /** @var list<class-string> */
    private const array SETUP_SOURCES = [
        QuestionnaireLevel::class,
        SurveyCluster::class,
        SurveyClusterScheme::class,
        SurveyOption::class,
        SurveyQuestion::class,
        SurveySection::class,
    ];

    /** @var list<class-string> jadwal termasuk di sini karena ikut diperbarui saat kuesioner dikirim */
    private const array DATA_SOURCES = [
        AssessmentSession::class,
        SurveySubmission::class,
        SurveySubmissionIssue::class,
    ];

    /**
     * @template TValue
     *
     * @param  array<array-key, mixed>  $parameters  semua masukan yang memengaruhi hasil
     * @param  Closure(): TValue  $compute
     * @param  int  $freshMinutes  0 bila hasilnya harus selalu sama dengan data terbaru
     * @return TValue
     */
    public static function remember(string $name, array $parameters, Closure $compute, int $freshMinutes = self::FRESH_MINUTES): mixed
    {
        $key = "laporan:{$name}:".md5((string) json_encode([$parameters, self::userScope(), app()->getLocale()]));
        $setup = self::fingerprint(self::SETUP_SOURCES);
        $entry = self::usable(Cache::get($key), $setup);

        if ($entry === null || ! self::isFresh($entry, $freshMinutes)) {
            $entry = self::renew($key, $setup, $entry, $compute, $freshMinutes);
        }

        request()->attributes->set(self::TAKEN_AT, [...request()->attributes->get(self::TAKEN_AT, []), $name => $entry['taken_at']]);

        return $entry['data'];
    }

    /**
     * Semua laporan yang dibaca setelah ini, selama permintaan yang sama, memakai data terbaru.
     */
    public static function requireFresh(): void
    {
        request()->attributes->set(self::REQUIRED_SINCE, self::milliseconds());
    }

    /**
     * Kapan data laporan yang sudah dibaca pada permintaan ini diambil; yang paling lama bila lebih dari satu.
     */
    public static function takenAt(string ...$names): ?Carbon
    {
        $times = array_intersect_key(request()->attributes->get(self::TAKEN_AT, []), array_flip($names));

        return $times === [] ? null : Carbon::createFromTimestampMs(min($times), config('app.timezone'));
    }

    /**
     * Hanya satu permintaan yang menghitung. Yang lain memakai hasil lama, atau menunggu bila hasil
     * lama tidak ada atau pengguna meminta data terbaru.
     *
     * @param  Entry|null  $entry
     * @return Entry
     */
    private static function renew(string $key, string $setup, ?array $entry, Closure $compute, int $freshMinutes): array
    {
        $mustWait = $entry === null || $freshMinutes === 0 || request()->attributes->has(self::REQUIRED_SINCE);

        try {
            return Cache::lock("{$key}:kunci", 60)->block(
                $mustWait ? self::WAIT_SECONDS : 0,
                fn (): array => self::refreshed($key, $setup, $compute, $freshMinutes),
            );
        } catch (LockTimeoutException) {
            return $entry ?? self::refreshed($key, $setup, $compute, $freshMinutes);
        }
    }

    /**
     * @return Entry
     */
    private static function refreshed(string $key, string $setup, Closure $compute, int $freshMinutes): array
    {
        $entry = self::usable(Cache::get($key), $setup);
        if ($entry !== null && self::isFresh($entry, $freshMinutes)) {
            return $entry;
        }

        // Waktu dan penanda dicatat sebelum menghitung, agar kiriman yang masuk sesudahnya tidak terlewat.
        $takenAt = self::milliseconds();
        $source = self::fingerprint(self::DATA_SOURCES, withAnswers: true);

        $entry = $entry !== null && $entry['source'] === $source
            ? [...$entry, 'taken_at' => $takenAt]
            : [
                'data' => $compute(),
                'taken_at' => $takenAt,
                'expires_at' => $takenAt + self::KEEP_MINUTES * 60_000,
                'setup' => $setup,
                'source' => $source,
            ];

        Cache::put($key, $entry, Carbon::createFromTimestampMs($entry['expires_at']));

        return $entry;
    }

    /**
     * @return Entry|null
     */
    private static function usable(mixed $entry, string $setup): ?array
    {
        return is_array($entry) && ($entry['setup'] ?? null) === $setup && $entry['expires_at'] > self::milliseconds() ? $entry : null;
    }

    /**
     * @param  Entry  $entry
     */
    private static function isFresh(array $entry, int $freshMinutes): bool
    {
        return $entry['taken_at'] > self::milliseconds() - $freshMinutes * 60_000
            && $entry['taken_at'] >= request()->attributes->get(self::REQUIRED_SINCE, 0);
    }

    private static function milliseconds(): int
    {
        return (int) now()->getTimestampMs();
    }

    /**
     * Pengelola yang dibatasi level melihat data yang berbeda, jadi hasilnya tidak boleh tertukar.
     *
     * @return list<int>|null null bila pengguna melihat semua level
     */
    private static function userScope(): ?array
    {
        $user = auth()->user();

        return $user?->isLevelScopedOperator() ? $user->allowedQuestionnaireLevelIds() : null;
    }

    /**
     * Jawaban hanya pernah ditambahkan, jadi id terakhirnya sudah cukup.
     *
     * @param  list<class-string>  $models
     */
    private static function fingerprint(array $models, bool $withAnswers = false): string
    {
        $query = DB::query();
        if ($withAnswers) {
            $query->selectSub(SurveyAnswer::query()->toBase()->selectRaw('MAX(id)'), 'last_answer');
        }

        foreach ($models as $index => $model) {
            $source = $model::query()->withoutGlobalScopes()->toBase();
            $query->selectSub($source->clone()->selectRaw('COUNT(*)'), "total_{$index}")
                ->selectSub($source->clone()->selectRaw('MAX(updated_at)'), "latest_{$index}");
        }

        $marks = (array) $query->first();
        // Waktu tersimpan per detik: perubahan berikutnya pada detik yang sama tidak akan terlihat, jadi jangan dianggap pasti.
        $isSettled = (string) max(array_map(strval(...), array_filter($marks, is_string(...))) ?: ['']) < now()->toDateTimeString();

        return md5((string) json_encode([$marks, $withAnswers && ! $isSettled ? self::milliseconds() : null]));
    }
}
