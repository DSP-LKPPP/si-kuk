<?php

declare(strict_types=1);

namespace App\Integrations\AssessmentSessions\Providers;

class MockAssessmentSessionProvider
{
    /** @return list<array<string, mixed>> */
    public function sessions(): array
    {
        return [
            [
                'kode_sesi' => 'SESI-DEMO-001',
                'nama_kegiatan' => 'Uji Kompetensi Level 1 (Demo API)',
                'nama_lppbj' => 'Lembaga Pelatihan Demo',
                'metode_ujian' => 'CBT',
                'lokasi_ujian' => 'Jakarta (Data Simulasi)',
                'tanggal_mulai' => now()->addDay()->setTime(8, 0)->toDateTimeString(),
                'tanggal_selesai' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
                'status_sesi' => 'APPROVED',
                'aktor_bertugas' => [
                    ['nip' => '199501012022031001', 'nik' => null, 'email' => 'peserta.demo@example.test', 'tgl_lahir' => '1995-01-01', 'nama_lengkap' => 'Peserta Demo', 'peran' => 'PESERTA', 'status_kehadiran' => 'APPROVED'],
                    ['nip' => null, 'nik' => '3174010101850001', 'email' => 'pengawas.demo@example.test', 'tgl_lahir' => '1985-05-12', 'nama_lengkap' => 'Pengawas Demo', 'peran' => 'PENGAWAS', 'status_kehadiran' => 'BERTUGAS'],
                    ['nip' => null, 'nik' => '3174010101900002', 'email' => 'penyelenggara.demo@example.test', 'tgl_lahir' => '1990-03-20', 'nama_lengkap' => 'Penyelenggara Demo', 'peran' => 'PENYELENGGARA', 'status_kehadiran' => 'BERTUGAS'],
                ],
            ],
        ];
    }
}
