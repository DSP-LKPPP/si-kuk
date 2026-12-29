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

    public function __construct(private readonly ApiRequestLogger $requestLogger) {}

    public function isConfigured(): bool
    {
        return filled(config('integrations.metabase.base_url'))
            && filled(config('integrations.metabase.api_key'))
            && (int) config('integrations.metabase.supervisor_card_id') > 0;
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
            'parameters' => [[
                'type' => 'number/=',
                'target' => ['variable', ['template-tag', self::USER_ID_VARIABLE]],
                'value' => [(int) $externalId],
            ]],
        ]);

        // Tanpa pemeriksaan ini, question yang mengabaikan variabel akan menimpa akun dengan data orang lain.
        if ($row !== null && (string) ($row['id'] ?? '') !== $externalId) {
            $this->failLoggedRequest('user_mismatch');

            throw new MetabaseRequestException('Metabase mengembalikan pengguna yang berbeda. Pastikan question memakai variabel {{user_id}}.');
        }

        return $row;
    }

    /**
     * Menjalankan satu saved question Metabase dengan tepat satu request HTTP, tanpa retry.
     * SQL dikunci di Metabase; aplikasi hanya mengirim nilai variabel.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, scalar|null>|null null jika tidak ada pengguna yang cocok
     */
    private function fetchRow(array $payload): ?array
    {
        $response = $this->runSupervisorCard($payload);

        if (! $response->successful()) {
            // Metabase membalas HTTP 500, bukan 400, saat variabel yang dikirim tidak ada di question.
            if (str_contains((string) $response->json('message'), 'does not have a template tag')) {
                $this->failLoggedRequest('missing_variable');

                throw new MetabaseRequestException('Question di Metabase belum memakai variabel {{user_id}}, jadi belum bisa mengambil pengguna tertentu. Ganti ID di SQL question menjadi {{user_id}} bertipe Number.');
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

        if (count($rows) > 1) {
            $this->failLoggedRequest('too_many_rows');

            throw new MetabaseRequestException('Metabase mengembalikan lebih dari 1 data. Periksa filter ID dan LIMIT 1 pada question.');
        }

        if ($rows === []) {
            return null;
        }

        $columnNames = array_column($columns, 'name');

        if (! is_array($rows[0]) || count($columnNames) !== count($rows[0])) {
            $this->failLoggedRequest('invalid_response');

            throw new MetabaseRequestException('Format respons Metabase tidak dikenali.');
        }

        return array_intersect_key(
            array_combine($columnNames, $rows[0]),
            array_flip(self::ALLOWED_COLUMNS),
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function runSupervisorCard(array $payload): Response
    {
        if (! $this->isConfigured()) {
            throw new MetabaseRequestException('METABASE_URL, METABASE_API_KEY, dan METABASE_SUPERVISOR_CARD_ID wajib diisi di file .env.');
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
                ->post($baseUrl.'/api/card/'.(int) config('integrations.metabase.supervisor_card_id').'/query', $payload);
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
            $status === 400 => 'HTTP 400: Metabase menolak parameter. Pastikan variabel {{user_id}} bertipe Number.',
            $status === 401 => 'HTTP 401: API key tidak valid.',
            $status === 403 => 'HTTP 403: grup API key belum punya izin membuka question ini.',
            $status === 404 => 'HTTP 404: question tidak ditemukan. Periksa METABASE_URL dan METABASE_SUPERVISOR_CARD_ID.',
            $status >= 300 && $status < 400 => "HTTP {$status}: Metabase mengalihkan request. Periksa METABASE_URL (https dan domainnya).",
            $status >= 500 => "HTTP {$status}: terjadi kesalahan di server Metabase. Coba lagi nanti.",
            default => "HTTP {$status}: Metabase menolak atau gagal memproses request.",
        };
    }
}
