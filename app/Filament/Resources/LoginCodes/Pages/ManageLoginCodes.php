<?php

declare(strict_types=1);

namespace App\Filament\Resources\LoginCodes\Pages;

use App\Enums\Security\LoginCodeStatus;
use App\Filament\Resources\LoginCodes\Actions\IssueLoginCodeAction;
use App\Filament\Resources\LoginCodes\LoginCodeResource;
use App\Models\LoginCode;
use App\Models\LoginCodeRequest;
use App\Services\LoginCodeService;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

class ManageLoginCodes extends ManageRecords
{
    private const int RECENT_MINUTES = 10;

    private const int MAX_RECENT_CODES = 12;

    private const int MAX_PENDING_REQUESTS = 20;

    protected static string $resource = LoginCodeResource::class;

    public function getSubheading(): string
    {
        return 'Jalan cadangan untuk masuk saat email tidak bisa dikirim.';
    }

    /**
     * Dikirim LoginCodeRequestAlert saat penanda LoginCodePulse berganti; cukup merender ulang halaman.
     */
    #[On('login-codes-changed')]
    public function refreshCodes(): void {}

    protected function getHeaderActions(): array
    {
        return [IssueLoginCodeAction::make()];
    }

    public function issueForRequestAction(): Action
    {
        return IssueLoginCodeAction::forRequest();
    }

    public function rejectRequestAction(): Action
    {
        return Action::make('rejectRequest')
            ->label('Tolak')
            ->color('gray')
            ->size(Size::Small)
            ->authorize(fn (): bool => LoginCodeResource::canViewAny())
            ->requiresConfirmation()
            ->modalHeading('Tolak permintaan ini?')
            ->modalDescription('Pemintanya melihat bahwa permintaannya ditolak. Ia masih bisa meminta lagi.')
            ->modalSubmitActionLabel('Tolak permintaan')
            ->action(function (array $arguments): void {
                resolve(LoginCodeService::class)->reject(LoginCodeRequest::query()->findOrFail($arguments['request']), Auth::user());
            })
            ->successNotificationTitle('Permintaan ditolak');
    }

    /**
     * @return Collection<int, LoginCodeRequest>
     */
    public function getPendingRequests(): Collection
    {
        return LoginCodeRequest::query()->pending()->with('user.roles')->oldest('id')->limit(self::MAX_PENDING_REQUESTS)->get();
    }

    /**
     * Kode terakhir tiap email dalam beberapa menit ini, termasuk yang baru selesai, supaya admin yang
     * sedang menelepon langsung tahu hasilnya. Yang masih berlaku didahulukan, lalu buatan sendiri.
     *
     * @return Collection<int, LoginCode>
     */
    public function getRecentCodes(): Collection
    {
        return LoginCode::query()
            ->with(['user.roles', 'creator'])
            ->withLatestId()
            ->where('created_at', '>=', now()->subMinutes(self::RECENT_MINUTES))
            ->orderByRaw('case when created_by = ? then 0 else 1 end', [Auth::id()])
            ->latest('id')
            ->limit(self::MAX_RECENT_CODES)
            ->get()
            ->filter(fn (LoginCode $code): bool => (int) $code->latest_id === $code->getKey())
            ->sortBy(fn (LoginCode $code): int => $code->status() === LoginCodeStatus::Active ? 0 : 1)
            ->values();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(fn (): string => 'Salah memasukkan kode '.LoginCodeService::MAX_ATTEMPTS.' kali')
                ->description(fn (): string => 'Kode untuk '.LoginCode::query()->needsReplacement()->latest('id')->limit(5)->pluck('email')->implode(', ').' sudah hangus. Hubungi orangnya dulu. Kalau bukan dia yang mencoba, jangan buat kode baru.')
                ->danger()
                ->visible(fn (): bool => LoginCode::query()->needsReplacement()->exists()),
            View::make('filament.resources.login-codes.partials.requests'),
            View::make('filament.resources.login-codes.partials.live-codes'),
            EmbeddedTable::make(),
        ]);
    }
}
