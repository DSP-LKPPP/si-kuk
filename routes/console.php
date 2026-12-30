<?php

use App\Console\Commands\SyncMetabaseProctors;
use App\Integrations\Metabase\Clients\MetabaseClient;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Penugasan bisa berubah menjelang ujian dan BAP masuk sesudahnya, jadi keduanya ditarik berkala.
Schedule::command(SyncMetabaseProctors::class)
    ->twiceDaily(6, 13)
    ->when(fn (): bool => resolve(MetabaseClient::class)->isScheduleConfigured())
    ->withoutOverlapping();
