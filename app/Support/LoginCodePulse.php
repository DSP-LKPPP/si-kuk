<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Penanda acak yang berganti setiap kali kode masuk atau permintaannya berubah. Halaman yang menunggu
 * perubahan cukup membandingkan penanda ini, dan baru memuat datanya saat penandanya berbeda.
 */
class LoginCodePulse
{
    private const string CACHE_KEY = 'login-codes:pulse';

    public static function touch(): void
    {
        Cache::forever(self::CACHE_KEY, Str::random(12));
    }

    public static function version(): string
    {
        return (string) Cache::get(self::CACHE_KEY, '');
    }

    /**
     * Tanda tangan URL menggantikan pemeriksaan sesi, sehingga tidak perlu query sesi, akun, dan izin.
     */
    public static function url(): string
    {
        return URL::signedRoute('login-codes.pulse', absolute: false);
    }
}
