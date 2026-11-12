<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class AssessmentSessionSyncService
{
    /**
     * Create a new class instance.
     */
    public function syncMock(?int $triggeredBy = null): array
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('Provider API demo hanya dapat digunakan di local/testing.');
        }

        $token = (string) config('services.lkpp_exam.mock_token');
        $url = (string) config('services.lkpp_exam.base_url');

        if ($token === '' || $url === '') {
            throw new \RuntimeException('LKPP_EXAM_MOCK_TOKEN dan LKPP_EXAM_BASE_URL wajib diatur untuk sync demo HTTP.');
        }

        $sessions = Http::acceptJson()
            ->withToken($token)
            ->connectTimeout(3)
            ->timeout(10)
            ->get(rtrim($url, '/') . '/api/demo/assessment-sessions')
            ->throw()
            ->json('data');

        if (! is_array($sessions)) {
            throw new \UnexpectedValueException('Respons API demo tidak memiliki data sesi yang valid.');
        }

        return $this->sync($triggeredBy, 'mock-http', $sessions);
    }

    /** @param list<array<string, mixed>> $sessions
     * @return array{sessions: int, actors: int}
     */
    public function sync(?int $triggeredBy, string $provider, array $sessions): array
    {
        $logId = DB::table('api_sync_logs')->insertGetId([
            'provider' => $provider,
            'status' => 'running',
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sessionCount = 0;
        $actorCount = 0;

        try {
            foreach ($sessions as $payload) {
                Validator::make($payload, [
                    'kode_sesi' => ['required', 'string', 'max:100'],
                    'nama_kegiatan' => ['required', 'string', 'max:255'],
                    'tanggal_mulai' => ['nullable', 'date'],
                    'tanggal_selesai' => ['nullable', 'date'],
                    'aktor_bertugas' => ['present', 'array'],
                    'aktor_bertugas.*.nama_lengkap' => ['required', 'string', 'max:255'],
                    'aktor_bertugas.*.nip' => ['nullable', 'string', 'max:60'],
                    'aktor_bertugas.*.nik' => ['nullable', 'string', 'max:60'],
                    'aktor_bertugas.*.email' => ['nullable', 'email', 'max:255'],
                    'aktor_bertugas.*.tgl_lahir' => ['nullable', 'date'],
                    'aktor_bertugas.*.peran' => ['required', 'in:PESERTA,PENGAWAS,PENYELENGGARA'],
                    'aktor_bertugas.*.status_kehadiran' => ['nullable', 'string', 'max:30'],
                ])->validate();
            }

            DB::transaction(function () use ($sessions, &$sessionCount, &$actorCount): void {
                foreach ($sessions as $payload) {
                    $data = $payload;
                    $actors = $data['aktor_bertugas'] ?? [];
                    unset($data['aktor_bertugas']);

                    $session = AssessmentSession::query()->updateOrCreate(
                        ['external_code' => $data['kode_sesi']],
                        [
                            'source' => 'api',
                            'external_status' => $data['status_sesi'] ?? null,
                            'name' => $data['nama_kegiatan'],
                            'description' => $data['nama_lppbj'] ?? null,
                            'location' => $data['lokasi_ujian'] ?? null,
                            'delivery_mode' => Str::contains(Str::lower($data['metode_ujian'] ?? ''), 'online') ? 'online' : 'ujian_daerah',
                            'starts_at' => $data['tanggal_mulai'] ?? null,
                            'ends_at' => $data['tanggal_selesai'] ?? null,
                            'status' => ($data['status_sesi'] ?? '') === 'APPROVED' ? 'open' : 'draft',
                            'metadata' => ['api_method' => $data['metode_ujian'] ?? null],
                        ],
                    );
                    $sessionCount++;

                    foreach ($actors as $actor) {
                        $identity = ($actor['nip'] ?? null) ?: ($actor['nik'] ?? null);
                        $email = $actor['email'] ?? null;
                        $user = $identity
                            ? User::query()->firstOrNew(['identity_number' => $identity])
                            : User::query()->firstOrNew(['email' => $email]);

                        if (! $user->exists && $identity && $email) {
                            $user = User::query()->where('email', $email)->first() ?? $user;
                        }

                        $user->name = $actor['nama_lengkap'];
                        $user->email = $email ?: ($user->email ?: Str::lower(Str::random(20)) . '@invalid.local');
                        $user->identity_number = $identity;
                        $user->birth_date = $actor['tgl_lahir'] ?? null;
                        $user->password ??= Hash::make(Str::random(48));
                        $user->save();

                        $role = match (Str::upper($actor['peran'])) {
                            'PESERTA' => 'peserta',
                            'PENGAWAS' => 'pengawas',
                            'PENYELENGGARA' => 'pelaksana',
                            default => null,
                        };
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

            DB::table('api_sync_logs')->where('id', $logId)->update([
                'status' => 'success',
                'sessions_synced' => $sessionCount,
                'actors_synced' => $actorCount,
                'message' => 'Sinkronisasi berhasil.',
                'finished_at' => now(),
                'updated_at' => now(),
            ]);

            return ['sessions' => $sessionCount, 'actors' => $actorCount];
        } catch (Throwable $exception) {
            DB::table('api_sync_logs')->where('id', $logId)->update([
                'status' => 'failed',
                'message' => Str::limit($exception->getMessage(), 2000),
                'finished_at' => now(),
                'updated_at' => now(),
            ]);

            throw $exception;
        }
    }
}
