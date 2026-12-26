<?php

declare(strict_types=1);

namespace App\Enums\Support;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SupportTicketCategory: string implements HasColor, HasLabel
{
    case Problem = 'problem';
    case Bug = 'bug';
    case Innovation = 'innovation';

    public function getLabel(): string
    {
        return match ($this) {
            self::Problem => 'Masalah',
            self::Bug => 'Bug',
            self::Innovation => 'Inovasi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Problem => 'warning',
            self::Bug => 'danger',
            self::Innovation => 'info',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Problem => 'Kendala akun, penugasan, atau pengisian',
            self::Bug => 'Fitur error atau tidak berjalan semestinya',
            self::Innovation => 'Ide atau saran untuk pengembangan portal',
        };
    }

    /**
     * Teks formulir portal yang menyesuaikan jenis laporan.
     *
     * @return array{subjectPlaceholder: string, messageLabel: string, messagePlaceholder: string, submitLabel: string, tipsTitle: string, tips: list<string>}
     */
    public function formContent(): array
    {
        return match ($this) {
            self::Problem => [
                'subjectPlaceholder' => 'Contoh: Kuesioner tidak muncul di menu Survei',
                'messageLabel' => 'Apa kendala Anda?',
                'messagePlaceholder' => 'Contoh: Saya terdaftar sebagai peserta ujian tanggal 12, tetapi kuesionernya belum terlihat di daftar survei.',
                'submitLabel' => 'Kirim laporan masalah',
                'tipsTitle' => 'Agar cepat dibantu',
                'tips' => ['Sebutkan nama kegiatan atau tanggal ujian.', 'Tulis pesan yang muncul di layar, bila ada.', 'Jangan cantumkan password Anda.'],
            ],
            self::Bug => [
                'subjectPlaceholder' => 'Contoh: Tombol Kirim tidak merespons di ponsel',
                'messageLabel' => 'Apa yang terjadi?',
                'messagePlaceholder' => 'Contoh: Setelah semua pertanyaan terisi, tombol Kirim ditekan tetapi halaman tidak berubah.',
                'submitLabel' => 'Kirim laporan bug',
                'tipsTitle' => 'Agar bug mudah ditelusuri',
                'tips' => ['Tulis langkah secara berurutan.', 'Salin pesan error persis seperti yang tampil.', 'Sebutkan apakah bug selalu muncul atau kadang-kadang.'],
            ],
            self::Innovation => [
                'subjectPlaceholder' => 'Contoh: Pengingat sebelum kuesioner ditutup',
                'messageLabel' => 'Apa ide Anda?',
                'messagePlaceholder' => 'Contoh: Portal mengirim pengingat satu hari sebelum tenggat kepada peserta yang belum mengisi.',
                'submitLabel' => 'Kirim usulan',
                'tipsTitle' => 'Agar ide mudah dipertimbangkan',
                'tips' => ['Mulai dari kebutuhan yang ingin dijawab.', 'Fokus pada satu ide per usulan.', 'Beri contoh penggunaannya sehari-hari.'],
            ],
        };
    }

    /**
     * Isian tambahan (opsional) yang disimpan di kolom details.
     *
     * @return array<string, array{label: string, placeholder: string}>
     */
    public function detailFields(): array
    {
        return match ($this) {
            self::Problem => [
                'tried' => ['label' => 'Yang sudah dicoba', 'placeholder' => 'Contoh: Sudah keluar lalu masuk lagi, dan mencoba peramban lain.'],
            ],
            self::Bug => [
                'steps' => ['label' => 'Langkah sampai bug muncul', 'placeholder' => "1. Buka menu Survei\n2. Isi semua pertanyaan\n3. Tekan Kirim"],
                'expected' => ['label' => 'Yang seharusnya terjadi', 'placeholder' => 'Contoh: Jawaban terkirim dan muncul di Riwayat.'],
            ],
            self::Innovation => [
                'benefit' => ['label' => 'Manfaatnya untuk siapa?', 'placeholder' => 'Contoh: Peserta tidak melewatkan tenggat dan tingkat respons naik.'],
            ],
        };
    }
}
