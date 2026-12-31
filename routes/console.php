<?php

use App\Console\Commands\SyncMetabaseProctors;
use App\Console\Commands\SyncMetabaseSchedules;
use App\Integrations\Metabase\Clients\MetabaseClient;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mati secara bawaan (METABASE_AUTO_SYNC); selama mati, jadwal hanya ditarik lewat tombol.
// Jadwal disimpan jauh sebelum hari ujian supaya Metabase yang down pada H-2 sampai hari-H tidak berpengaruh.
// Dijalankan tiap jam agar penarikan yang gagal tersambung sendiri; jadwal yang datanya masih baru dilewati.
Schedule::command(SyncMetabaseSchedules::class)
    ->hourlyAt(15)
    ->when(fn (): bool => config('integrations.metabase.auto_sync') && resolve(MetabaseClient::class)->isScheduleConfigured())
    ->withoutOverlapping(120);

// Penugasan bisa berubah menjelang ujian dan BAP masuk sesudahnya, jadi keduanya ditarik berkala.
Schedule::command(SyncMetabaseProctors::class)
    ->twiceDaily(6, 13)
    ->when(fn (): bool => resolve(MetabaseClient::class)->isScheduleConfigured())
    ->withoutOverlapping();
