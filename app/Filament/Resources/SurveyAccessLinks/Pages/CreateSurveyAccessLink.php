<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyAccessLinks\Pages;

use App\Filament\Resources\SurveyAccessLinks\SurveyAccessLinkResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateSurveyAccessLink extends CreateRecord
{
    protected static string $resource = SurveyAccessLinkResource::class;

    protected string $plainToken = '';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->plainToken = Str::random(48);
        $data['token_hash'] = hash('sha256', $this->plainToken);
        $data['token_prefix'] = substr($this->plainToken, 0, 8);

        return $data;
    }

    protected function afterCreate(): void
    {
        Notification::make()
            ->title('Data link akses tersimpan')
            ->body('Token akses (salin sekarang): ' . $this->plainToken . '. Halaman publik untuk mengisi form belum diaktifkan pada versi ini.')
            ->warning()
            ->persistent()
            ->send();
    }
}
