<?php

declare(strict_types=1);

namespace App\Integrations\AssessmentSessions\Mappers;

use Illuminate\Support\Str;

class AssessmentSessionPayloadMapper
{
    /**
     * Map the current demo payload to the local assessment-session fields.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function sessionAttributes(array $payload): array
    {
        return [
            'name' => $payload['nama_kegiatan'],
            'description' => $payload['nama_lppbj'] ?? null,
            'location' => $payload['lokasi_ujian'] ?? null,
            'delivery_mode' => Str::contains(Str::lower($payload['metode_ujian'] ?? ''), 'online')
                ? 'online'
                : 'ujian_daerah',
            'starts_at' => $payload['tanggal_mulai'] ?? null,
            'ends_at' => $payload['tanggal_selesai'] ?? null,
            'status' => ($payload['status_sesi'] ?? '') === 'APPROVED' ? 'open' : 'draft',
            'metadata' => ['api_method' => $payload['metode_ujian'] ?? null],
        ];
    }

    public function memberRole(string $externalRole): ?string
    {
        return match (Str::upper($externalRole)) {
            'PESERTA' => 'peserta',
            'PENGAWAS' => 'pengawas',
            'PENYELENGGARA' => 'pelaksana',
            default => null,
        };
    }
}
