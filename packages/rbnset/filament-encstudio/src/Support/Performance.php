<?php

namespace Rbnset\FilamentEncstudio\Support;

/**
 * Request-scoped performance helpers.
 *
 * The memo is deliberately isolated per Laravel request. This matters for
 * Octane/Swoole/RoadRunner where PHP workers can stay alive across requests.
 * No persistent cache is introduced here, so user-specific Filament metadata
 * cannot leak between users.
 */
final class Performance
{
    /** @var array<string, mixed> */
    private static array $memo = [];

    private static ?string $requestId = null;

    /** @template T */
    public static function remember(string $key, callable $resolver): mixed
    {
        self::syncRequestScope();

        if (array_key_exists($key, self::$memo)) {
            return self::$memo[$key];
        }

        return self::$memo[$key] = $resolver();
    }

    public static function reset(): void
    {
        self::$memo = [];
        self::$requestId = null;
    }

    private static function syncRequestScope(): void
    {
        if (! function_exists('app') || ! app()->bound('request')) {
            return;
        }

        $request = app('request');
        $requestId = is_object($request) ? (string) spl_object_id($request) : null;

        if (self::$requestId !== $requestId) {
            self::$memo = [];
            self::$requestId = $requestId;
        }
    }

    public static function enabled(): bool
    {
        return (bool) config('filament-encstudio.performance.enabled', true);
    }

    public static function debug(): bool
    {
        return self::enabled() && (bool) config('filament-encstudio.performance.debug', false);
    }

    public static function clampQuery(string $query): string
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query) ?? '');

        return mb_substr(
            $query,
            0,
            (int) config('filament-encstudio.performance.command_palette.max_query_length', 80),
        );
    }

    /** @param iterable<mixed> $items */
    public static function take(iterable $items, int $limit): array
    {
        $limit = max(0, $limit);
        if ($limit === 0) {
            return [];
        }

        $result = [];
        foreach ($items as $item) {
            $result[] = $item;
            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }
}
