<?php

declare(strict_types=1);

namespace App\Integrations\Metabase\Clients;

use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Monitoring\Services\ApiRequestLogger;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MetabaseClient
{
    public const PROVIDER_CODE = 'metabase';

    /** Nama variabel di dalam SQL question, ditulis {{user_id}} di Metabase. */
    private const USER_ID_VARIABLE = 'user_id';

    /** Kolom yang boleh diteruskan ke aplikasi; kolom lain dari Metabase dibuang. */
    private const ALLOWED_COLUMNS = [
        'id',
        'name',
        'birth_date',
        'handphone',
        'email',
        'gender',
        'nip',
        'nik',
        'nrp',
        'last_education',
        'exam_number',
        'employment',
        'institution',
    ];

    private const SCHEDULE_COLUMNS = [
        'id_jadwal',
        'id_kegiatan',
        'nama_sesi',
        'id_lembaga',
        'penyelenggara',
        'id_akun_penyelenggara',
        'nama_akun_penyelenggara',
        'email_akun_penyelenggara',
        'pengawas_penugasan',
        'pengawas_bap',
        'mulai',
        'selesai',
        'status',
        'jenis_tuk',
        'kode_skema',
        'nama_skema',
        'nama_tuk',
        'alamat_tuk',
        'kuota',
        'peserta_terdaftar',
        'jumlah_sesi',
        'hadir_per_kegiatan',
        'bap_id',
        'bap_jumlah',
        'bap_lulus',
        'bap_diskualifikasi',
        'bap_nilai_tertinggi',
        'bap_nilai_terendah',
        'bap_persen_lulus',
        'bap_keterangan',
        'bap_lokasi',
        'bap_mulai',
        'bap_selesai',
        'bap_dibuat',
    ];

    private const SCHEDULE_PARTICIPANT_COLUMNS = [
        'id_jadwal',
        'id_pengguna',
        'nama',
        'email',
        'nip',
        'nik',
        'nrp',
        'birth_date',
        'handphone',
        'gender',
        'last_education',
        'employment',
        'instansi',
        'nomor_ujian',
        'nilai_ujian',
        'hasil_ujian',
        'hasil_dipublikasi',
        'nomor_sertifikat',
    ];

    private const PROCTOR_COLUMNS = ['id_pengawas', 'nama', 'email'];

    /** Metabase memotong hasil di jumlah ini tanpa memberi tahu. */
    private const MAX_ROWS = 2000;

    public function __construct(private readonly ApiRequestLogger $requestLogger) {}

    public function isConfigured(): bool
    {
        return $this->hasCredentials() && $this->cardId('supervisor_card_id') > 0;
    }

    public function isScheduleConfigured(): bool
    {
        return $this->hasCredentials()
            && $this->cardId('schedule_card_id') > 0
            && $this->cardId('schedule_participants_card_id') > 0;
    }

    public function isProctorDirectoryConfigured(): bool
    {
        return $this->hasCredentials() && $this->cardId('proctors_card_id') > 0;
    }

    /**
     * Semua akun yang berperan sebagai pengawas di PPSDM.
     *
     * @return list<array<string, scalar|null>>
     */
    public function fetchProctors(): array
    {
        return $this->fetchRows('proctors_card_id', ['ignore_cache' => true], self::PROCTOR_COLUMNS, 'id_pengawas');
    }

    /**
     * @param  string  $from  tanggal awal, format Y-m-d
     * @param  string  $until  tanggal akhir (termasuk), format Y-m-d
     * @return list<array<string, scalar|null>>
     */
    public function fetchSchedules(string $from, string $until): array
    {
        return $this->fetchRows('schedule_card_id', [
            'ignore_cache' => true,
            'parameters' => [
                $this->parameter('date/single', 'dari', $from),
                $this->parameter('date/single', 'sampai', $until),
            ],
        ], self::SCHEDULE_COLUMNS, 'id_jadwal');
    }

    /**
     * @return list<array<string, scalar|null>>
     */
    public function fetchScheduleParticipants(string $scheduleId): array
    {
        $rows = $this->fetchRows('schedule_participants_card_id', [
            'ignore_cache' => true,
            'parameters' => [$this->parameter('number/=', 'id_jadwal', [(int) $scheduleId])],
        ], self::SCHEDULE_PARTICIPANT_COLUMNS, 'id_jadwal');

        foreach ($rows as $row) {
            if ((string) $row['id_jadwal'] !== $scheduleId) {
                $this->failLoggedRequest('schedule_mismatch');

                throw new MetabaseRequestException('Metabase mengembalikan peserta dari jadwal yang berbeda. Periksa variabel {{id_jadwal}}.');
            }
        }

        return $rows;
    }

    /**
     * Mengambil pengguna bawaan question, yaitu nilai default variabel di Metabase.
     *
     * @return array<string, scalar|null>|null null jika tidak ada pengguna yang cocok
     */
    public function fetchSupervisor(): ?array
    {
        return $this->fetchRow(['ignore_cache' => false]);
    }

    /**
     * Mengambil satu pengguna berdasarkan ID Metabase. Cache dilewati agar datanya terbaru.
     *
     * @return array<string, scalar|null>|null null jika tidak ada pengguna yang cocok
     */
    public function fetchUser(string $externalId): ?array
    {
        $row = $this->fetchRow([
            'ignore_cache' => true,
            'parameters' => [$this->parameter('number/=', self::USER_ID_VARIABLE, [(int) $externalId])],
        ]);

        // Tanpa pemeriksaan ini, question yang mengabaikan variabel akan menimpa akun dengan data orang lain.
        if ($row !== null && (string) ($row['id'] ?? '') !== $externalId) {
            $this->failLoggedRequest('user_mismatch');

            throw new MetabaseRequestException('Metabase mengembalikan pengguna yang berbeda. Pastikan question memakai variabel {{user_id}}.');
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, scalar|null>|null null jika tidak ada pengguna yang cocok
     */
    private function fetchRow(array $payload): ?array
    {
        $rows = $this->fetchRows('supervisor_card_id', $payload, self::ALLOWED_COLUMNS);

        if (count($rows) > 1) {
            $this->failLoggedRequest('too_many_rows');

            throw new MetabaseRequestException('Metabase mengembalikan lebih dari 1 data. Periksa filter ID dan LIMIT 1 pada question.');
        }

        return $rows[0] ?? null;
    }

    /**
     * Menjalankan satu saved question Metabase dengan tepat satu request HTTP, tanpa retry.
     * SQL dikunci di Metabase; aplikasi hanya mengirim nilai variabel.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $allowedColumns
     * @return list<array<string, scalar|null>>
     */
    private function fetchRows(string $cardConfigKey, array $payload, array $allowedColumns, ?string $requiredColumn = null): array
    {
        $response = $this->runCard($cardConfigKey, $payload);

        if (! $response->successful()) {
            // Metabase membalas HTTP 500, bukan 400, saat variabel yang dikirim tidak ada di question.
            if (str_contains((string) $response->json('message'), 'does not have a template tag')) {
                $this->failLoggedRequest('missing_variable');

                $variables = array_map(static fn (array $parameter): string => '{{'.$parameter['target'][1][1].'}}', $payload['parameters'] ?? []);

                throw new MetabaseRequestException('Question di Metabase belum memakai variabel '.implode(' dan ', $variables).'. Periksa SQL dan nama variabelnya, lalu simpan question.');
            }

            throw new MetabaseRequestException($this->httpErrorMessage($response->status()));
        }

        $columns = $response->json('data.cols');
        $rows = $response->json('data.rows');

        // Metabase dapat membalas HTTP 2xx walaupun query di database gagal.
        if ($response->json('status') === 'failed' || filled($response->json('error'))) {
            $error = $response->json('error');

            $this->failLoggedRequest('query_error');

            throw new MetabaseRequestException('Query di Metabase gagal: '.Str::limit(is_string($error) ? $error : 'tanpa keterangan', 300));
        }

        if (! is_array($columns) || ! is_array($rows)) {
            $this->failLoggedRequest('invalid_response');

            throw new MetabaseRequestException('Format respons Metabase tidak dikenali.');
        }

        if (count($rows) >= self::MAX_ROWS) {
            $this->failLoggedRequest('too_many_rows');

            throw new MetabaseRequestException('Hasilnya mencapai batas '.self::MAX_ROWS.' baris sehingga mungkin terpotong. Persempit rentang datanya.');
        }

        $columnNames = array_column($columns, 'name');

        if ($rows !== [] && $requiredColumn !== null && ! in_array($requiredColumn, $columnNames, true)) {
            $this->failLoggedRequest('missing_column');

            throw new MetabaseRequestException("Question tidak mengirim kolom {$requiredColumn}. Pastikan nomor question di .env tidak tertukar.");
        }

        return array_map(function (mixed $row) use ($columnNames, $allowedColumns): array {
            if (! is_array($row) || count($columnNames) !== count($row)) {
                $this->failLoggedRequest('invalid_response');

                throw new MetabaseRequestException('Format respons Metabase tidak dikenali.');
            }

            return array_intersect_key(array_combine($columnNames, $row), array_flip($allowedColumns));
        }, array_values($rows));
    }

    /**
     * @return array{type: string, target: array{string, array{string, string}}, value: mixed}
     */
    private function parameter(string $type, string $variable, mixed $value): array
    {
        return ['type' => $type, 'target' => ['variable', ['template-tag', $variable]], 'value' => $value];
    }

    private function hasCredentials(): bool
    {
        return filled(config('integrations.metabase.base_url')) && filled(config('integrations.metabase.api_key'));
    }

    private function cardId(string $configKey): int
    {
        return (int) config("integrations.metabase.{$configKey}");
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function runCard(string $cardConfigKey, array $payload): Response
    {
        if (! $this->hasCredentials() || $this->cardId($cardConfigKey) <= 0) {
            throw new MetabaseRequestException('METABASE_URL, METABASE_API_KEY, dan METABASE_'.Str::upper($cardConfigKey).' wajib diisi di file .env.');
        }

        $baseUrl = rtrim((string) config('integrations.metabase.base_url'), '/');

        if (! Str::startsWith($baseUrl, 'https://') && ! app()->environment(['local', 'testing'])) {
            throw new MetabaseRequestException('METABASE_URL wajib memakai HTTPS.');
        }

        // Redirect dimatikan supaya API key tidak ikut terkirim ke host lain.
        $request = Http::acceptJson()
            ->withHeaders(['X-API-Key' => (string) config('integrations.metabase.api_key')])
            ->connectTimeout((int) config('integrations.metabase.connect_timeout'))
            ->timeout((int) config('integrations.metabase.timeout'))
            ->withOptions(['verify' => (string) config('integrations.metabase.ca_bundle')])
            ->withoutRedirecting();

        try {
            return $this->requestLogger
                ->instrument($request, self::PROVIDER_CODE)
                ->post($baseUrl.'/api/card/'.$this->cardId($cardConfigKey).'/query', $payload);
        } catch (ConnectionException $exception) {
            throw new MetabaseRequestException($this->connectionErrorMessage($exception));
        }
    }

    private function failLoggedRequest(string $errorType): void
    {
        $this->requestLogger->markLatestAsFailed(self::PROVIDER_CODE, $errorType);
    }

    private function connectionErrorMessage(ConnectionException $exception): string
    {
        return match (true) {
            str_contains($exception->getMessage(), 'cURL error 60') => 'Sertifikat HTTPS Metabase tidak dapat diverifikasi. Periksa METABASE_CA_BUNDLE.',
            str_contains($exception->getMessage(), 'cURL error 28') => 'Waktu tunggu ke Metabase habis. Request tidak diulang; coba lagi beberapa saat lagi.',
            default => 'Tidak dapat terhubung ke Metabase. Request tidak diulang; periksa METABASE_URL dan jaringan.',
        };
    }

    private function httpErrorMessage(int $status): string
    {
        return match (true) {
            $status === 400 => 'HTTP 400: Metabase menolak parameter. Periksa tipe variabel di question.',
            $status === 401 => 'HTTP 401: API key tidak valid.',
            $status === 403 => 'HTTP 403: grup API key belum punya izin membuka question ini.',
            $status === 404 => 'HTTP 404: question tidak ditemukan. Periksa METABASE_URL dan nomor question di file .env.',
            $status >= 300 && $status < 400 => "HTTP {$status}: Metabase mengalihkan request. Periksa METABASE_URL (https dan domainnya).",
            $status >= 500 => "HTTP {$status}: terjadi kesalahan di server Metabase. Coba lagi nanti.",
            default => "HTTP {$status}: Metabase menolak atau gagal memproses request.",
        };
    }
}
