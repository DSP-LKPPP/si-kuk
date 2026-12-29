<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Actions;

use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Services\MetabaseUserSyncService;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class SyncFromMetabaseAction
{
    private const COOLDOWN_SECONDS = 30;

    private const COLUMN_LABELS = [
        'name' => 'nama',
        'email' => 'email',
        'birth_date' => 'tanggal lahir',
        'phone' => 'nomor telepon',
        'institution' => 'instansi',
        'identity_number' => 'NIK/NIP akun',
        'nip' => 'NIP',
        'nik' => 'NIK',
        'nrp' => 'NRP',
        'gender' => 'jenis kelamin',
        'last_education' => 'pendidikan terakhir',
        'exam_number' => 'nomor ujian',
        'employment' => 'pekerjaan',
    ];

    public static function make(): Action
    {
        return Action::make('sync_metabase')
            ->label('Sync dari Metabase')
            ->icon('heroicon-o-arrow-path')
            ->authorize('update')
            ->visible(fn (User $record): bool => $record->isManagedByMetabase())
            ->disabled(fn (): bool => ! resolve(MetabaseClient::class)->isConfigured())
            ->requiresConfirmation()
            ->modalHeading('Perbarui data dari Metabase?')
            ->modalDescription('Data diri diganti dengan data terbaru dari Metabase. Password, peran, dan status akun tidak berubah.')
            ->modalSubmitActionLabel('Ya, sync')
            ->action(fn (User $record) => self::sync($record));
    }

    private static function sync(User $user): void
    {
        $rateLimitKey = 'metabase-user-sync:'.$user->getKey();

        if (! RateLimiter::attempt($rateLimitKey, 1, static fn (): bool => true, self::COOLDOWN_SECONDS)) {
            Notification::make()
                ->warning()
                ->title('Tunggu '.RateLimiter::availableIn($rateLimitKey).' detik sebelum sync lagi')
                ->send();

            return;
        }

        try {
            $result = resolve(MetabaseUserSyncService::class)->refresh($user, Auth::id());
        } catch (MetabaseRequestException|MetabaseSyncException $exception) {
            Notification::make()
                ->danger()
                ->title('Sync gagal, data tidak berubah')
                ->body(e($exception->getMessage()))
                ->persistent()
                ->send();

            return;
        }

        $user->refresh();
        $changedLabels = array_map(static fn (string $column): string => self::COLUMN_LABELS[$column] ?? $column, $result['changed']);

        Notification::make()
            ->success()
            ->title($changedLabels === [] ? 'Tidak ada perubahan' : count($changedLabels).' data diperbarui')
            ->body($changedLabels === [] ? 'Data di aplikasi sudah sama dengan Metabase.' : 'Berubah: '.implode(', ', $changedLabels).'.')
            ->send();
    }
}
