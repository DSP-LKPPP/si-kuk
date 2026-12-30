# Integrasi API

Dokumen ini menjelaskan fondasi integrasi API yang sudah tersedia, batasan implementasi saat ini, serta keputusan yang perlu disepakati sebelum aplikasi dihubungkan ke API ujian resmi. Baca dokumen ini sebelum menambahkan provider atau mengubah skema integrasi.

> **Status:** fondasi dan simulasi lokal tersedia. Belum ada adapter produksi untuk API ujian resmi. Contoh dokumentasi INAPROC yang pernah dirujuk belum cukup untuk memastikan kontrak, autentikasi, atau aturan API ujian yang sebenarnya.

## Ringkasan

Integrasi API dikelompokkan di `app/Integrations` agar transport HTTP, validasi payload, pemetaan data, pencatatan sinkronisasi, dan monitoring tidak tersebar di master data atau halaman Filament.

Prinsip yang sudah diterapkan:

- Provider API dan mapping ID eksternal disimpan di tabel integrasi, bukan sebagai kolom sumber eksternal di `assessment_sessions`.
- ID eksternal dibedakan berdasarkan provider. Satu data lokal dapat memiliki mapping dari lebih dari satu provider.
- Payload divalidasi dan dipetakan sebelum disimpan. Penyimpanan data sesi dalam satu proses sinkronisasi menggunakan transaksi.
- Permintaan HTTP yang diinstrumentasi dicatat tanpa query string, header, token, atau body.
- Simulasi API dibatasi untuk local/testing dan tidak boleh digunakan sebagai integrasi produksi.

## Yang sudah diterapkan

- Kontrak `AssessmentSessionApiProvider` untuk mengambil sesi dari provider.
- Client HTTP demo dengan Bearer token, timeout, retry terbatas untuk gangguan koneksi, HTTP 5xx, dan HTTP 429.
- Endpoint simulasi lokal dengan payload contoh dan perlindungan Bearer token.
- Validasi payload dan mapper terpisah dari client HTTP.
- Sinkronisasi idempoten berdasarkan `provider_id + external_id` untuk sesi ujian.
- Penyimpanan status dan ringkasan hasil proses pada log sinkronisasi.
- Tabel provider bersama, mapping sesi eksternal, dan log permintaan HTTP.
- Grup navigasi Filament **Monitoring** dengan halaman **Monitoring API** dan **Kesehatan Aplikasi**; keduanya dibatasi ke `admin` dan `super_admin`.
- Halaman API untuk ringkasan harian, grafik 30 hari, serta tabel/filter log.
- Halaman kesehatan aplikasi untuk status koneksi database, runtime PHP/Laravel, dan memori request PHP.
- Pengujian untuk simulasi, sinkronisasi ulang, validasi payload, retry, metrik, privasi query string, dan hak akses.

## Struktur kode

```text
app/Integrations/
├── AssessmentSessions/
│   ├── Clients/       # Client HTTP demo; kelak dapat ditambah adapter resmi
│   ├── Contracts/     # Kontrak provider API sesi ujian
│   ├── Mappers/       # Pemetaan payload eksternal ke model lokal
│   ├── Models/        # Mapping sesi dan log sinkronisasi
│   ├── Providers/     # Data provider simulasi lokal
│   ├── Rules/         # Validasi payload sesi/aktor
│   └── Services/      # Orkestrasi sinkronisasi dan transaksi
└── Monitoring/
    ├── Models/        # Provider dan log permintaan
    └── Services/      # Instrumentasi HTTP dan agregasi metrik

app/Filament/Resources/ApiRequestLogs/
├── Pages/             # Halaman monitoring
├── Tables/            # Kolom dan filter log
└── Widgets/           # Ringkasan dan grafik 30 hari

app/Filament/Pages/Monitoring/
└── ApplicationHealthPage.php

database/migrations/   # Skema integrasi dan monitoring API
database/diagrams/si-kuk-schema.dbml
```

Komponen penting:

| Komponen | Tanggung jawab |
| --- | --- |
| `AssessmentSessionApiProvider` | Kontrak untuk memperoleh daftar payload sesi |
| `DemoAssessmentSessionApiClient` | HTTP client simulasi; bukan client API resmi |
| `AssessmentSessionPayloadRules` | Validasi struktur dan nilai payload simulasi |
| `AssessmentSessionPayloadMapper` | Pemetaan field dan peran eksternal ke nilai lokal |
| `AssessmentSessionSyncService` | Validasi, mapping ID eksternal, simpan sesi/aktor, dan tulis log sinkronisasi |
| `ApiRequestLogger` | Instrumentasi Guzzle `on_stats`; satu catatan per percobaan HTTP yang tercatat |
| `ApiRequestMetrics` | Agregasi permintaan hari ini dan volume harian 30 hari |
| `ApiRequestLogResource` | Halaman Monitoring API Filament yang hanya dapat dilihat admin/super admin |
| `ApplicationHealthPage` | Halaman kesehatan aplikasi; tidak mengklaim sebagai monitoring CPU/RAM host |

## Alur simulasi saat ini

1. Admin membuka daftar sesi ujian dan memilih **Uji GET API Demo** atau **Sinkronkan API Demo**.
2. `DemoAssessmentSessionApiClient` mengirim GET dengan Bearer token ke endpoint demo yang dikonfigurasi.
3. Controller endpoint demo membandingkan Bearer token dan mengembalikan payload simulasi. Endpoint mengembalikan 404 pada production; client juga menolak pemakaian di production.
4. `ApiRequestLogger` mencatat percobaan HTTP. Client melakukan retry hanya untuk kondisi yang dikonfigurasi, yaitu gangguan koneksi, HTTP 5xx, dan HTTP 429.
5. Untuk sinkronisasi, semua payload divalidasi sebelum perubahan data sesi dimasukkan ke transaksi.
6. Mapper mengubah field sesi dan peran aktor eksternal ke nilai lokal. Mapping sesi ditulis ke `api_assessment_session_mappings`.
7. Hasil proses—berhasil atau gagal—dicatat di `api_sync_logs`.

**Uji GET** memeriksa keberhasilan request, bentuk dasar `data` berupa daftar, dan jumlah sesi; tindakan ini tidak menjalankan sinkronisasi. **Sinkronisasi** memvalidasi payload dan mengubah data lokal.

### Aturan pemetaan simulasi (bukan kontrak resmi)

Mapper saat ini memetakan status `APPROVED` ke status lokal `open`, sedangkan status sesi lain menjadi `draft`. Metode yang mengandung kata `online` menjadi `online`; metode lainnya menjadi `ujian_daerah`. Peran `PESERTA`, `PENGAWAS`, dan `PENYELENGGARA` dipetakan ke peran lokal. Aturan-aturan ini harus dikonfirmasi dan disesuaikan dengan kontrak API resmi sebelum digunakan untuk data produksi.

## Skema database dan normalisasi

Migrasi integrasi API dipisahkan dan diberi nama khusus. Perubahan berikutnya terkait provider, mapping eksternal, log sinkronisasi, atau log request sebaiknya tetap berada di migration khusus integrasi API—jangan menambahkan kolom provider/API ke tabel master tanpa alasan domain yang disepakati.

| Tabel | Fungsi dan relasi utama |
| --- | --- |
| `api_providers` | Referensi provider dengan `code` unik dan nama yang dapat dibaca. Dipakai bersama oleh mapping, log sinkronisasi, dan log request. |
| `api_assessment_session_mappings` | Relasi provider ke `assessment_sessions`. Satu kegiatan bisa punya beberapa baris, satu per sesi (`assessment_session_slot_id`), yang dikelompokkan lewat `external_group_id` (`id_kegiatan` di Metabase). Menyimpan `external_id`, `external_status`, serta waktu sinkronisasi terakhir. Kombinasi provider dan ID eksternal unik. |
| `api_sync_logs` | Satu catatan per proses sinkronisasi: status, jumlah sesi/aktor, pesan, pemicu, waktu mulai dan selesai. `provider_id` nullable agar riwayat tetap ada jika provider dihapus. |
| `api_request_logs` | Satu catatan per percobaan request terinstrumentasi: provider, metode, path endpoint, status HTTP, durasi, hasil, jenis error, dan waktu request. |
| `assessment_session_members` | Tetap menjadi relasi lokal antara sesi dan pengguna. Saat ini menyimpan snapshot `identity_number`, `email`, `full_name`, dan `attendance_status` dari proses import/sinkronisasi. |

`assessment_sessions` tidak lagi menyimpan kolom API `source`, `external_code`, dan `external_status`; kolom mapping tersebut dipindahkan ke `api_assessment_session_mappings`. Migrasi mengadopsi mapping lama ke provider `legacy-import`.

### Riwayat migration integrasi

- [2026_11_11_050827_create_api_sync_logs_table.php](../../database/migrations/2026_11_11_050827_create_api_sync_logs_table.php) membuat log proses sinkronisasi.
- [2026_12_01_022706_create_api_providers_table.php](../../database/migrations/2026_12_01_022706_create_api_providers_table.php) membuat registry provider, mengisi provider dari nilai log lama, lalu mengganti kolom teks provider pada `api_sync_logs` dengan relasi `provider_id`.
- [2026_12_01_022709_move_assessment_session_api_mapping_to_integration_tables.php](../../database/migrations/2026_12_01_022709_move_assessment_session_api_mapping_to_integration_tables.php) memindahkan mapping sesi eksternal dari `assessment_sessions` ke tabel mapping khusus.
- [2026_12_01_024340_create_api_request_logs_table.php](../../database/migrations/2026_12_01_024340_create_api_request_logs_table.php) membuat tabel log percobaan HTTP untuk fitur monitoring.
- [2026_11_11_050826_add_api_actor_fields_to_assessment_session_members.php](../../database/migrations/2026_11_11_050826_add_api_actor_fields_to_assessment_session_members.php) menambahkan snapshot identitas/kehadiran pada pivot aktor yang masih digunakan saat ini.

### Batas normalisasi yang perlu diketahui

Normalisasi provider dan mapping **sesi** sudah diterapkan. Data aktor belum memiliki tabel mapping eksternal khusus: sinkronisasi saat ini mencocokkan aktor ke `users` menggunakan NIP/NIK atau email, lalu menyimpan sebagian snapshot pada pivot `assessment_session_members`. Sebelum integrasi resmi, sepakati apakah dibutuhkan mapping aktor/provider tersendiri, aturan identitas utama, dan pemisahan data sumber eksternal dari profil pengguna lokal.

Diagram skema saat ini ada di [database/diagrams/si-kuk-schema.dbml](../../database/diagrams/si-kuk-schema.dbml).

## Monitoring permintaan HTTP

Resource Filament **Monitoring API** berada di grup navigasi **Monitoring**.

- Ringkasan hari ini: total request, berhasil, gagal, dan rata-rata durasi.
- Grafik garis harian 30 hari: total percobaan, berhasil, dan gagal.
- Tabel log dengan filter provider dan hasil, serta waktu, metode, endpoint, kode HTTP, durasi, dan jenis error.
- Setiap retry yang mencapai transport HTTP dihitung sebagai percobaan terpisah; grafik bukan hitungan proses sinkronisasi.
- `status_code` kosong dan `error_type=connection_error` (ditambah kode cURL bila ada, misalnya `connection_error:28` untuk waktu habis atau `connection_error:60` untuk sertifikat HTTPS) digunakan saat tidak ada respons HTTP; respons non-2xx dicatat sebagai kegagalan HTTP.
- Catatan request dibuat oleh `ApiRequestLogger` melalui opsi Guzzle `on_stats`. Hanya client yang secara eksplisit memakai `instrument()` yang tercatat. Saat ini client demo adalah client yang diinstrumentasi; ini bukan pemantauan otomatis untuk semua HTTP request aplikasi.

### Privasi dan retensi log

Log request menyimpan **path** endpoint tanpa query string. Token/Bearer header, header lain, request body, dan response body tidak dimasukkan ke `api_request_logs`. Hindari menambahkan data pribadi atau rahasia ke kolom log baru tanpa tinjauan keamanan dan kebutuhan yang jelas.

Belum ada kebijakan retensi atau penghapusan otomatis. Volume log dapat terus bertambah; retensi, akses operasional, dan kebutuhan audit perlu ditentukan sebelum pemakaian produksi.

## Kesehatan aplikasi vs. monitoring server

Halaman **Kesehatan Aplikasi** berada dalam grup **Monitoring** dan diperbarui setiap 30 detik selama halaman terbuka. Halaman ini memeriksa koneksi database menggunakan `SELECT 1`, menampilkan latensi query, versi PHP/Laravel, environment, dan penggunaan memori untuk request PHP yang sedang berjalan. Pemeriksaan database yang gagal dilaporkan ke log aplikasi.

Data tersebut bukan statistik server: memori request PHP bukan total RAM host, dan halaman ini belum memantau CPU, disk host, queue worker, layanan sistem, uptime dari sudut pandang eksternal, ataupun penggunaan/billing cloud. Pemeriksaan yang membutuhkan koneksi provider atau agent tidak dapat bekerja universal tanpa mengetahui platform deployment. Untuk menambahkannya, tentukan provider/OS dan mekanisme akses terlebih dahulu; jangan menampilkan estimasi sebagai metrik nyata.

## Konfigurasi simulasi lokal

Konfigurasi ada di `config/integrations.php`; nama environment yang tersedia juga dicantumkan di `.env.example`.

| Environment | Fungsi |
| --- | --- |
| `LKPP_EXAM_DEMO_BASE_URL` | Base URL endpoint simulasi; default-nya menggunakan `APP_URL` |
| `LKPP_EXAM_DEMO_ENDPOINT` | Path endpoint simulasi |
| `LKPP_EXAM_DEMO_TOKEN` | Bearer token untuk simulasi lokal |
| `ASSESSMENT_SESSIONS_API_CONNECT_TIMEOUT` | Batas waktu koneksi dalam detik |
| `ASSESSMENT_SESSIONS_API_TIMEOUT` | Batas waktu request dalam detik |

Jangan menyimpan kredensial provider sungguhan di tabel database, source code, atau README. Gunakan environment/secret manager yang sesuai. Nilai contoh di `.env.example` hanya untuk simulasi; ganti token demo lokal dan jangan menganggapnya sebagai konfigurasi produksi.

## Checklist sebelum menghubungkan API resmi

Prioritas menunjukkan urutan risiko sebelum go-live: **Tinggi** berarti penghambat produksi; **Sedang** berarti harus disepakati untuk integrasi yang andal; **Rendah** berarti peningkatan operasional setelah kebutuhan utama jelas.

### Prioritas tinggi — wajib sebelum produksi

- [ ] Dapatkan dan tinjau kontrak API resmi/versioned: base URL sandbox dan produksi, endpoint, metode, skema request/response, pagination, serta versi API.
- [ ] Konfirmasi pemilik API dan aturan akses: OAuth/client credentials, API key, mTLS, IP allowlist, masa berlaku token, dan proses rotasi rahasia.
- [ ] Sepakati pemetaan field, status sesi, status aktor, peran, zona waktu, format tanggal, nilai kosong, serta perilaku untuk nilai yang tidak dikenal.
- [ ] Sepakati kepemilikan data dan konflik update: field mana yang boleh ditimpa API, field mana yang tetap dikelola lokal, dan bagaimana data lokal yang sudah berubah ditangani.
- [ ] Sepakati pencocokan aktor dan perlindungan data pribadi: NIP/NIK/email mana yang menjadi kunci, izin menyimpan snapshot, tujuan penggunaan, serta retensi data.
- [ ] Implementasikan adapter resmi di `AssessmentSessions/Clients` dan konfigurasi rahasia yang aman; jangan mengganti adapter demo sebelum sandbox dan pengujian kontrak lulus.
- [ ] Konfirmasi aturan rate limit dan retry provider, termasuk perilaku HTTP 429/`Retry-After`, timeout, backoff, dan operasi yang aman untuk diulang.
- [ ] Tetapkan retensi `api_request_logs`/`api_sync_logs`, batas akses, serta prosedur respons jika log berisi informasi sensitif atau pertumbuhan storage berlebihan.
- [ ] Uji migrasi dan proses sinkronisasi pada salinan/staging sebelum menerapkannya di produksi.

### Prioritas sedang — untuk keandalan operasional

- [ ] Tentukan pemicu sinkronisasi: manual, terjadwal, webhook, atau kombinasi; jika terjadwal, tentukan antrean, frekuensi, concurrency, dan perlindungan duplikasi.
- [ ] Sepakati pagination/cursor, batas batch, sinkronisasi incremental, dan cara melanjutkan proses setelah gagal di tengah batch.
- [ ] Tentukan penanganan penghapusan/nonaktif di sumber: apakah menonaktifkan sesi lokal, menghapus mapping, atau menyimpan status tombstone.
- [ ] Tentukan korelasi log request dengan proses sinkronisasi (misalnya `sync_run_id`/correlation ID) agar kegagalan satu proses dapat ditelusuri dari awal sampai akhir.
- [ ] Pertimbangkan tabel mapping aktor eksternal terpisah jika satu aktor dapat berasal dari banyak provider atau aturan pencocokan perlu audit.
- [ ] Tentukan alur rekonsiliasi/backfill mapping `legacy-import` dan penanganan konflik ID eksternal antar-provider.
- [ ] Tambahkan pengujian kontrak dengan payload resmi tersanitasi serta pengujian untuk pagination, duplikasi, rate limit, dan kegagalan parsial.
- [ ] Pastikan zona waktu aplikasi, database, metrik harian, serta timestamp dari provider konsisten.

### Prioritas rendah — peningkatan setelah kebutuhan terukur

- [ ] Tentukan ambang alert untuk lonjakan kegagalan, durasi tinggi, atau tidak adanya request yang diharapkan.
- [ ] Tambahkan filter periode/provider dan ringkasan per endpoint bila operator membutuhkannya.
- [ ] Evaluasi ekspor log atau dashboard eksternal setelah volume dan kebutuhan operasional diketahui.
- [ ] Evaluasi retensi otomatis/arsip jika volume log sudah dapat diperkirakan dan kebijakan retensi disetujui.

## Cara menambahkan provider resmi

Ikuti urutan ini setelah checklist kontrak dan keamanan prioritas tinggi disepakati:

1. Tambahkan konfigurasi provider di `config/integrations.php`; rahasia hanya berasal dari environment/secret manager.
2. Buat client/adapter yang mengimplementasikan `AssessmentSessionApiProvider`. Jangan menaruh request HTTP di halaman Filament atau controller.
3. Gunakan timeout dan aturan retry yang sesuai kontrak resmi. Instrumentasikan request dengan `ApiRequestLogger` agar masuk monitoring.
4. Perbarui `AssessmentSessionPayloadRules` dan mapper berdasarkan kontrak yang disetujui, bukan asumsi dari payload demo.
5. Periksa apakah actor identity mapping dan status mapping sudah disetujui. Jika skema baru diperlukan, buat migration khusus integrasi dan perbarui diagram.
6. Pertahankan unique key provider + external ID dan uji sinkronisasi berulang agar tidak membuat duplikasi.
7. Tambahkan tes client/kontrak dan sinkronisasi dengan respons tersanitasi; pastikan token, query rahasia, dan payload pribadi tidak masuk log.
8. Uji sandbox, migrasi, pemulihan setelah gagal, dan dampak retry sebelum mengganti binding provider.

## Migrasi dan pengujian

Di lingkungan pengembangan, jalankan migrasi yang belum diterapkan dengan:

```bash
php artisan migrate
```

Tes terfokus yang tersedia:

```bash
php artisan test --compact tests/Feature/AssessmentSessionApiSyncTest.php
php artisan test --compact tests/Feature/ApiRequestMonitoringTest.php
php artisan test --compact tests/Feature/ApiRequestLogResourceTest.php
php artisan test --compact tests/Feature/ApplicationHealthMonitoringTest.php
```

Jika mengubah file PHP, jalankan formatter proyek:

```bash
vendor/bin/pint --dirty --format agent
```

Jangan mengubah migration yang sudah pernah diterapkan pada lingkungan bersama/produksi. Buat migration baru, rencanakan kompatibilitas deploy, dan uji rollback dengan mempertimbangkan bahwa rollback mapping lama tidak dapat merepresentasikan seluruh relasi multi-provider.

## Referensi utama

- [AssessmentSessionSyncService](AssessmentSessions/Services/AssessmentSessionSyncService.php)
- [DemoAssessmentSessionApiClient](AssessmentSessions/Clients/DemoAssessmentSessionApiClient.php)
- [AssessmentSessionPayloadRules](AssessmentSessions/Rules/AssessmentSessionPayloadRules.php)
- [AssessmentSessionPayloadMapper](AssessmentSessions/Mappers/AssessmentSessionPayloadMapper.php)
- [ApiRequestLogger](Monitoring/Services/ApiRequestLogger.php)
- [ApiRequestMetrics](Monitoring/Services/ApiRequestMetrics.php)
- [ApiRequestLogResource](../Filament/Resources/ApiRequestLogs/ApiRequestLogResource.php)
