<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Services\MetabaseScheduleSyncService;
use App\Models\AssessmentSession;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('metabase:sync-proctors')]
#[Description('Memperbarui pengawas jadwal tersimpan dari penugasan atau BAP di Metabase, dari ujian mendatang sampai kuesionernya ditutup')]
class SyncMetabaseProctors extends Command
{
    private const UPCOMING_DAYS = 14;

    public function handle(MetabaseClient $client, MetabaseScheduleSyncService $service): int
    {
        try {
            $schedules = $client->fetchSchedules(
                today()->subDays(AssessmentSession::QUESTIONNAIRE_OPEN_DAYS_AFTER_EXAM)->toDateString(),
                today()->addDays(self::UPCOMING_DAYS)->toDateString(),
            );
            $result = $service->syncProctors($schedules);
        } catch (MetabaseRequestException|MetabaseSyncException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Pengawas terisi di {$result['sessions']} kegiatan, {$result['accounts_created']} akun baru, {$result['without_account']} tanpa akun.");

        return self::SUCCESS;
    }
}
