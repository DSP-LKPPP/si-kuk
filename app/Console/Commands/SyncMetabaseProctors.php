<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Services\MetabaseScheduleSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('metabase:sync-proctors')]
#[Description('Memperbarui pengawas dan BAP jadwal tersimpan dari Metabase, untuk ujian 30 hari terakhir dan 14 hari ke depan')]
class SyncMetabaseProctors extends Command
{
    private const UPCOMING_DAYS = 14;

    /** BAP bisa baru diisi lama setelah ujian selesai. */
    private const PAST_DAYS = 30;

    public function handle(MetabaseClient $client, MetabaseScheduleSyncService $service): int
    {
        try {
            $schedules = $client->fetchSchedules(
                today()->subDays(self::PAST_DAYS)->toDateString(),
                today()->addDays(self::UPCOMING_DAYS)->toDateString(),
            );
            $result = $service->syncProctors($schedules);
        } catch (MetabaseRequestException|MetabaseSyncException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Pengawas terisi di {$result['sessions']} kegiatan, {$result['accounts_created']} akun baru, {$result['without_account']} tanpa akun. BAP terisi di {$result['reports']} kegiatan.");

        return self::SUCCESS;
    }
}
