<?php

declare(strict_types=1);

namespace App\Filament\Resources\LoginCodes\Livewire;

use App\Filament\Resources\LoginCodes\LoginCodeResource;
use App\Models\LoginCodeRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Memberi tahu admin di halaman mana pun saat ada permintaan kode masuk yang baru.
 */
class LoginCodeRequestAlert extends Component
{
    #[Locked]
    public int $lastSeenId = 0;

    public function mount(): void
    {
        $this->lastSeenId = (int) LoginCodeRequest::query()->max('id');
    }

    public function check(): void
    {
        if (! LoginCodeResource::canViewAny()) {
            return;
        }

        $newRequests = LoginCodeRequest::query()->pending()->where('id', '>', $this->lastSeenId)->latest('id')->get();

        if ($newRequests->isEmpty()) {
            return;
        }

        $this->lastSeenId = $newRequests->first()->id;
        $this->dispatch('refresh-sidebar');

        Notification::make()
            ->warning()
            ->title($newRequests->count() === 1 ? 'Ada permintaan kode masuk' : "Ada {$newRequests->count()} permintaan kode masuk")
            ->body(e($newRequests->take(3)->pluck('email')->implode(', ')))
            ->actions([Action::make('open')->label('Lihat permintaan')->url(LoginCodeResource::getUrl())])
            ->persistent()
            ->send();
    }

    public function render(): View
    {
        return view('filament.resources.login-codes.request-alert');
    }
}
