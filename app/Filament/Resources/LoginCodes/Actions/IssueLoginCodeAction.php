<?php

declare(strict_types=1);

namespace App\Filament\Resources\LoginCodes\Actions;

use App\Filament\Resources\LoginCodes\LoginCodeResource;
use App\Models\LoginCode;
use App\Models\LoginCodeRequest;
use App\Models\User;
use App\Services\LoginCodeService;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class IssueLoginCodeAction
{
    /**
     * Untuk tombol di atas tabel: emailnya diketik, termasuk email yang belum punya akun.
     */
    public static function make(): Action
    {
        return self::base('issue_login_code')
            ->label('Buat kode masuk')
            ->schema([
                TextInput::make('email')->label('Email pengguna')->email()->required()->maxLength(255)
                    ->live(onBlur: true)
                    ->helperText(fn (?string $state): string => self::describeEmail($state)),
                self::identityCheckbox(),
            ])
            ->action(fn (array $data, Action $action) => self::issue($data['email'], $action));
    }

    public static function forUser(): Action
    {
        return self::base('issue_login_code')
            ->label('Buat kode masuk')
            ->modalHeading(fn (User $record): string => "Buat kode masuk untuk {$record->name}")
            ->visible(fn (User $record): bool => filled($record->email)
                && resolve(LoginCodeService::class)->denialReason($record, Auth::user()) === null)
            ->schema([self::identityCheckbox()])
            ->action(function (User $record, Action $action): void {
                self::issue($record->email, $action);
                // Kode dan hitung mundurnya tampil di halaman Kode Masuk.
                $action->redirect(LoginCodeResource::getUrl());
            });
    }

    public static function forLoginCode(): Action
    {
        return self::base('reissue_login_code')
            ->label('Buat kode baru')
            ->modalHeading(fn (LoginCode $record): string => "Buat kode baru untuk {$record->email}")
            ->visible(fn (LoginCode $record): bool => $record->canBeReissued())
            ->schema([self::identityCheckbox()])
            ->action(fn (LoginCode $record, Action $action) => self::issue($record->email, $action));
    }

    public static function forRequest(): Action
    {
        return self::base('issueForRequest')
            ->label('Buat kode')
            ->size(Size::Small)
            ->modalHeading(fn (array $arguments): string => 'Buat kode untuk '.LoginCodeRequest::query()->find($arguments['request'])?->email)
            ->schema([self::identityCheckbox()])
            ->action(fn (array $arguments, Action $action) => self::issue(LoginCodeRequest::query()->findOrFail($arguments['request'])->email, $action));
    }

    private static function base(string $name): Action
    {
        return Action::make($name)
            ->icon('heroicon-o-key')
            ->authorize(fn (): bool => LoginCodeResource::canViewAny())
            ->modalWidth(Width::Large)
            ->modalDescription('Pakai saat email tidak bisa dikirim. Kode berlaku '.LoginCodeService::VALID_MINUTES.' menit, sekali pakai, dan hangus setelah '.LoginCodeService::MAX_ATTEMPTS.' kali salah. Kode lama untuk email yang sama langsung tidak berlaku.')
            ->modalSubmitActionLabel('Buat kode');
    }

    private static function identityCheckbox(): Checkbox
    {
        return Checkbox::make('is_identity_checked')
            ->label('Saya sudah memastikan orang ini pemilik akunnya')
            ->helperText('Cocokkan NIK/NIP atau nomor ujian, lalu hubungi lewat nomor telepon yang terdaftar. Siapa pun yang memegang kode ini bisa masuk ke akunnya.')
            ->accepted()
            ->validationMessages(['accepted' => 'Pastikan dulu identitas orangnya.']);
    }

    private static function describeEmail(?string $email): string
    {
        if (blank($email)) {
            return 'Sama dengan email yang diketik pengguna di halaman masuk.';
        }

        $user = User::query()->where('email', Str::lower(trim($email)))->first();

        return $user !== null
            ? "Akun ditemukan: {$user->name}."
            : 'Belum ada akun dengan email ini. Kodenya akan membuka halaman pendaftaran.';
    }

    private static function issue(string $email, Action $action): void
    {
        try {
            resolve(LoginCodeService::class)->issue($email, Auth::user());
        } catch (DomainException $exception) {
            Notification::make()->danger()->title('Kode belum dibuat')->body($exception->getMessage())->persistent()->send();
            $action->halt();
        }

        Notification::make()
            ->success()
            ->title('Kode dibuat')
            ->body('Sampaikan langsung ke orangnya sebelum waktunya habis.')
            ->send();
    }
}
