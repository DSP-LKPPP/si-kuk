<?php

declare(strict_types=1);

namespace App\Integrations\AssessmentSessions\Rules;

class AssessmentSessionPayloadRules
{
    /**
     * Validation rules for the current simulated payload; replace them with the agreed API contract.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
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
        ];
    }
}
