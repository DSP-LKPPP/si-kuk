<?php

declare(strict_types=1);

namespace App\Integrations\AssessmentSessions\Services;

use App\Integrations\AssessmentSessions\Contracts\AssessmentSessionApiProvider;
use App\Integrations\AssessmentSessions\Mappers\AssessmentSessionPayloadMapper;
use App\Integrations\AssessmentSessions\Models\ApiAssessmentSessionMapping;
use App\Integrations\AssessmentSessions\Models\ApiSyncLog;
use App\Integrations\AssessmentSessions\Rules\AssessmentSessionPayloadRules;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\AssessmentSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/** Coordinates validation and transactional persistence for external assessment sessions. */
class AssessmentSessionSyncService
{
    public function __construct(
        private readonly AssessmentSessionApiProvider $apiProvider,
        private readonly AssessmentSessionPayloadRules $payloadRules,
        private readonly AssessmentSessionPayloadMapper $payloadMapper,
    ) {}

    /**
     * @return array{sessions: int, actors: int}
     */
    public function syncMock(?int $triggeredBy = null): array
    {
        return $this->sync($triggeredBy, 'mock-http', $this->apiProvider->fetchSessions());
    }

    /**
     * @param  list<array<string, mixed>>  $sessions
     * @return array{sessions: int, actors: int}
     */
    public function sync(?int $triggeredBy, string $providerCode, array $sessions): array
    {
        $providerCode = Str::lower(trim($providerCode));

        if ($providerCode === '' || Str::length($providerCode) > 30) {
            throw new InvalidArgumentException('Kode provider wajib diisi dan maksimal 30 karakter.');
        }

        $provider = ApiProvider::query()->firstOrCreate(
            ['code' => $providerCode],
            ['name' => Str::headline(str_replace(['-', '_'], ' ', $providerCode))],
        );
        $syncLog = ApiSyncLog::query()->create([
            'provider_id' => $provider->id,
            'status' => 'running',
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
        ]);

        $sessionCount = 0;
        $actorCount = 0;

        try {
            foreach ($sessions as $payload) {
                Validator::make($payload, $this->payloadRules->rules())->validate();
            }

            DB::transaction(function () use ($provider, $sessions, &$sessionCount, &$actorCount): void {
                foreach ($sessions as $payload) {
                    $mapping = ApiAssessmentSessionMapping::query()
                        ->where('provider_id', $provider->id)
                        ->where('external_id', $payload['kode_sesi'])
                        ->first();

                    if ($mapping === null) {
                        $mapping = ApiAssessmentSessionMapping::query()
                            ->where('external_id', $payload['kode_sesi'])
                            ->whereHas('provider', fn ($query) => $query->where('code', 'legacy-import'))
                            ->first();
                    }

                    $session = $mapping?->assessmentSession ?? new AssessmentSession;
                    $session->fill($this->payloadMapper->sessionAttributes($payload));
                    $session->save();
                    $sessionCount++;

                    if ($mapping === null) {
                        $mapping = new ApiAssessmentSessionMapping;
                    }

                    $mapping->provider()->associate($provider);
                    $mapping->assessmentSession()->associate($session);
                    $mapping->external_id = $payload['kode_sesi'];
                    $mapping->external_status = $payload['status_sesi'] ?? null;
                    $mapping->last_synced_at = now();
                    $mapping->save();

                    foreach ($payload['aktor_bertugas'] ?? [] as $actor) {
                        $identity = ($actor['nip'] ?? null) ?: ($actor['nik'] ?? null);
                        $email = $actor['email'] ?? null;
                        $user = $identity
                            ? User::query()->firstOrNew(['identity_number' => $identity])
                            : User::query()->firstOrNew(['email' => $email]);

                        if (! $user->exists && $identity && $email) {
                            $user = User::query()->where('email', $email)->first() ?? $user;
                        }

                        $user->name = $actor['nama_lengkap'];
                        $user->email = $email ?: ($user->email ?: Str::lower(Str::random(20)).'@invalid.local');
                        $user->identity_number = $identity;
                        $user->birth_date = $actor['tgl_lahir'] ?? null;
                        $user->password ??= Hash::make(Str::random(48));
                        $user->save();

                        $role = $this->payloadMapper->memberRole($actor['peran']);

                        if (! $role) {
                            continue;
                        }

                        $pivot = [
                            'role' => $role,
                            'identity_number' => $identity,
                            'email' => $email,
                            'full_name' => $actor['nama_lengkap'],
                            'attendance_status' => $actor['status_kehadiran'] ?? null,
                        ];

                        if ($session->members()->whereKey($user->getKey())->wherePivot('role', $role)->exists()) {
                            $session->members()->updateExistingPivot($user->getKey(), $pivot, false);
                        } else {
                            $session->members()->attach($user->getKey(), $pivot);
                        }

                        $actorCount++;
                    }
                }
            });

            $syncLog->update([
                'status' => 'success',
                'sessions_synced' => $sessionCount,
                'actors_synced' => $actorCount,
                'message' => 'Sinkronisasi berhasil.',
                'finished_at' => now(),
            ]);

            return ['sessions' => $sessionCount, 'actors' => $actorCount];
        } catch (Throwable $exception) {
            $syncLog->update([
                'status' => 'failed',
                'message' => Str::limit($exception->getMessage(), 2000),
                'finished_at' => now(),
            ]);

            throw $exception;
        }
    }
}
