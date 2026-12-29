<?php

declare(strict_types=1);

namespace App\Filament\Pages\Monitoring;

use App\Enums\Participant\Gender;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Services\MetabaseUserSyncService;
use App\Integrations\Monitoring\Models\ApiRequestLog;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;

class MetabaseTestPage extends Page
{
    private const RATE_LIMIT_KEY = 'metabase-supervisor-test';

    private const COOLDOWN_SECONDS = 30;

    protected string $view = 'filament.pages.monitoring.metabase-test';

    protected static ?string $title = 'Uji API Metabase';

    protected static ?string $navigationLabel = 'Uji API Metabase';

    protected static string|\UnitEnum|null $navigationGroup = 'Monitoring';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?int $navigationSort = 3;

    protected ?string $subheading = 'Mengambil 1 data pengguna dari Metabase. Data baru tersimpan di database lokal setelah Anda klik Simpan ke Lokal.';

    /**
     * Dikunci agar data yang disimpan selalu persis seperti yang diterima dari Metabase.
     *
     * @var array<string, scalar|null>|null
     */
    #[Locked]
    public ?array $supervisor = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('fetch_supervisor')
                ->label('Get 1 Data')
                ->icon('heroicon-o-arrow-down-tray')
                ->authorize(fn (): bool => self::canAccess())
                ->disabled(fn (): bool => ! resolve(MetabaseClient::class)->isConfigured())
                ->requiresConfirmation()
                ->modalHeading('Ambil 1 data dari Metabase?')
                ->modalDescription('Aplikasi mengirim tepat 1 request, tanpa pengulangan otomatis.')
                ->modalSubmitActionLabel('Ya, ambil data')
                ->action(fn () => $this->fetchSupervisor()),
            Action::make('save_supervisor')
                ->label('Simpan ke Lokal')
                ->icon('heroicon-o-circle-stack')
                ->color('success')
                ->authorize(fn (): bool => self::canAccess())
                ->visible(fn (): bool => $this->supervisor !== null)
                ->requiresConfirmation()
                ->modalHeading('Simpan data ini ke database lokal?')
                ->modalDescription('Jika akunnya sudah ada, data dirinya diganti dengan data Metabase; password, peran, dan status akun tidak berubah. Jika belum, akun Peserta baru dibuat. Akun admin tidak pernah dihubungkan. Tidak ada request ke Metabase.')
                ->modalSubmitActionLabel('Ya, simpan')
                ->action(fn () => $this->saveSupervisor()),
        ];
    }

    private function saveSupervisor(): void
    {
        if ($this->supervisor === null) {
            return;
        }

        try {
            $result = resolve(MetabaseUserSyncService::class)->sync($this->supervisor, auth()->id());
        } catch (MetabaseSyncException $exception) {
            Notification::make()
                ->danger()
                ->title('Data belum disimpan')
                ->body($exception->getMessage())
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title($result['created'] ? 'Akun baru dibuat dan data disimpan' : 'Akun yang sudah ada berhasil diperbarui')
            ->send();
    }

    private function fetchSupervisor(): void
    {
        $this->supervisor = null;

        if (! RateLimiter::attempt(self::RATE_LIMIT_KEY, 1, static fn (): bool => true, self::COOLDOWN_SECONDS)) {
            Notification::make()
                ->warning()
                ->title('Tunggu '.RateLimiter::availableIn(self::RATE_LIMIT_KEY).' detik sebelum mencoba lagi')
                ->body('Tidak ada request yang dikirim.')
                ->send();

            return;
        }

        try {
            $this->supervisor = resolve(MetabaseClient::class)->fetchSupervisor();
        } catch (MetabaseRequestException $exception) {
            Notification::make()
                ->danger()
                ->title('Gagal mengambil data')
                ->body(e($exception->getMessage()))
                ->persistent()
                ->send();

            return;
        }

        if ($this->supervisor === null) {
            Notification::make()
                ->warning()
                ->title('Terhubung, tetapi data tidak ditemukan')
                ->body('ID pengguna tidak ada, sudah dihapus, atau role-nya tidak sesuai filter di question Metabase.')
                ->persistent()
                ->send();

            return;
        }

        Notification::make()->success()->title('Berhasil mengambil 1 data')->send();
    }

    protected function getViewData(): array
    {
        $supervisor = $this->supervisor;

        if ($supervisor !== null && isset($supervisor['gender'])) {
            $supervisor['gender'] = Gender::tryFrom((int) $supervisor['gender'])?->label() ?? $supervisor['gender'];
        }

        return [
            'displayedSupervisor' => $supervisor,
            'isConfigured' => resolve(MetabaseClient::class)->isConfigured(),
            'fields' => [
                'id' => 'ID Pengguna',
                'name' => 'Nama Lengkap',
                'birth_date' => 'Tanggal Lahir',
                'handphone' => 'Nomor Telepon',
                'email' => 'Email',
                'gender' => 'Jenis Kelamin',
                'nip' => 'NIP',
                'nik' => 'NIK',
                'nrp' => 'NRP',
                'last_education' => 'Pendidikan Terakhir',
                'exam_number' => 'Nomor Ujian',
                'employment' => 'Pekerjaan',
                'institution' => 'Institusi',
            ],
            'logs' => ApiRequestLog::query()
                ->whereRelation('provider', 'code', MetabaseClient::PROVIDER_CODE)
                ->latest('id')
                ->limit(10)
                ->get(),
        ];
    }
}
