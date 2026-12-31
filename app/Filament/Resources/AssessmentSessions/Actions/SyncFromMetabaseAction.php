<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Actions;

use App\Filament\Pages\Monitoring\MetabaseSchedulePage;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Services\MetabaseSessionRefreshService;
use App\Models\AssessmentSession;
use App\Services\ExamSyncRequestService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class SyncFromMetabaseAction
{
    private const COOLDOWN_SECONDS = 30;

    private const MAX_SECONDS = 180;

    public static function make(): Action
    {
        return Action::make('sync_metabase')
            ->label('Sync dari Metabase')
            ->icon('heroicon-o-arrow-path')
            ->authorize(fn (): bool => MetabaseSchedulePage::canAccess())
            ->visible(fn (AssessmentSession $record): bool => $record->isManagedByMetabase())
            ->disabled(fn (): bool => ! resolve(MetabaseClient::class)->isScheduleConfigured())
            ->requiresConfirmation()
            ->modalHeading('Perbarui ujian ini dari Metabase?')
            ->modalDescription(fn (AssessmentSession $record): string => 'Jadwal, sesi, peserta dan hasil ujiannya, pengawas, penyelenggara, serta BAP disamakan dengan Metabase. Jawaban kuesioner, batas pengisian, lokasi rinci, dan orang yang ditambahkan manual tidak berubah.'
                .($record->metabaseMapping?->last_synced_at !== null ? ' Terakhir diperbarui '.$record->metabaseMapping->last_synced_at->diffForHumans().'.' : ''))
            ->modalSubmitActionLabel('Ya, sync')
            ->action(fn (AssessmentSession $record, Component $livewire) => self::sync($record, $livewire));
    }

    private static function sync(AssessmentSession $session, Component $livewire): void
    {
        $rateLimitKey = 'metabase-session-sync:'.$session->getKey();

        if (! RateLimiter::attempt($rateLimitKey, 1, static fn (): bool => true, self::COOLDOWN_SECONDS)) {
            Notification::make()
                ->warning()
                ->title('Tunggu '.RateLimiter::availableIn($rateLimitKey).' detik sebelum sync lagi')
                ->send();

            return;
        }

        set_time_limit(self::MAX_SECONDS);

        try {
            $result = resolve(MetabaseSessionRefreshService::class)->refresh($session, Auth::id());
        } catch (MetabaseRequestException|MetabaseSyncException $exception) {
            Notification::make()
                ->danger()
                ->title('Sync gagal')
                ->body(e($exception->getMessage()))
                ->persistent()
                ->send();

            return;
        }

        $matchedCount = resolve(ExamSyncRequestService::class)->matchPending();
        $notes = collect([
            $result['changes'] === [] ? 'Data di aplikasi sudah sama dengan Metabase.' : 'Berubah: '.implode(', ', $result['changes']).'.',
            $result['missing'] > 0 ? "{$result['missing']} sesi tidak ditemukan lagi di Metabase dan dibiarkan apa adanya." : null,
            $result['without_account'] > 0 ? "{$result['without_account']} orang belum terhubung ke akun." : null,
            $matchedCount > 0 ? "{$matchedCount} pengajuan sync terhubung." : null,
        ])->filter()->implode(' ');

        Notification::make()
            ->title($result['changes'] === [] ? 'Tidak ada perubahan' : 'Data ujian diperbarui')
            ->body($notes)
            ->status($result['missing'] > 0 ? 'warning' : 'success')
            ->send();

        // Tabel peserta dan petugas adalah komponen terpisah, jadi halamannya dimuat ulang.
        $livewire->redirect(AssessmentSessionResource::getUrl('view', ['record' => $session]));
    }
}
