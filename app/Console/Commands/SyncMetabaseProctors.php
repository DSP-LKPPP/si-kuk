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
#[Description('Mengisi pengawas jadwal tersimpan dari BAP di Metabase selama kuesionernya masih dibuka')]
class SyncMetabaseProctors extends Command
{
    public function handle(MetabaseClient $client, MetabaseScheduleSyncService $service): int
    {
        try {
            $schedules = $client->fetchSchedules(
                today()->subDays(AssessmentSession::QUESTIONNAIRE_OPEN_DAYS_AFTER_EXAM)->toDateString(),
                today()->toDateString(),
            );
            $result = $service->syncProctors($schedules);
        } catch (MetabaseRequestException|MetabaseSyncException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Pengawas terisi di {$result['sessions']} jadwal, {$result['accounts_created']} akun baru, {$result['without_account']} tanpa akun.");

        return self::SUCCESS;
    }
}
