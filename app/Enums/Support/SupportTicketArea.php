<?php

declare(strict_types=1);

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

enum SupportTicketArea: string implements HasLabel
{
    case Home = 'home';
    case Survey = 'survey';
    case SurveyFilling = 'survey_filling';
    case History = 'history';
    case Account = 'account';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Home => 'Beranda',
            self::Survey => 'Daftar survei',
            self::SurveyFilling => 'Pengisian kuesioner',
            self::History => 'Riwayat',
            self::Account => 'Akun & profil',
            self::Other => 'Lainnya',
        };
    }
}
