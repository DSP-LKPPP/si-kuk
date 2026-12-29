<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sengaja tidak masuk antrean agar kode tidak tersimpan sebagai teks di tabel jobs.
 */
class EmailVerificationCode extends Notification
{
    public function __construct(private readonly string $code, private readonly int $validMinutes) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode verifikasi · Kuesioner LKPP')
            ->greeting('Halo!')
            ->line('Masukkan kode berikut untuk melanjutkan pendaftaran akun Kuesioner LKPP:')
            ->line("**{$this->code}**")
            ->line("Kode berlaku selama {$this->validMinutes} menit. Jangan berikan kode ini kepada siapa pun.")
            ->line('Jika Anda tidak sedang mendaftar, abaikan email ini.')
            ->salutation('Salam, Tim Kuesioner LKPP');
    }
}
