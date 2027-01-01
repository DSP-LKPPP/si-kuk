<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Pages;

use App\Filament\Resources\SurveyClusterSchemes\SurveyClusterSchemeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSurveyClusterScheme extends EditRecord
{
    protected static string $resource = SurveyClusterSchemeResource::class;

    public static bool $formActionsAreSticky = true;

    public function getTitle(): string
    {
        return 'Ubah '.$this->getRecord()->name;
    }

    protected function getRedirectUrl(): ?string
    {
        return SurveyClusterSchemeResource::canView($this->getRecord())
            ? SurveyClusterSchemeResource::getUrl('view', ['record' => $this->getRecord()])
            : null;
    }

    /**
     * Pengaturan yang tidak tampil di formulir (mis. katalog butir rujukan) tetap dipertahankan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $existing = is_array($this->getRecord()->settings) ? $this->getRecord()->settings : [];
        $incoming = is_array($data['settings'] ?? null) ? $data['settings'] : [];

        $data['settings'] = array_replace($existing, $incoming);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Hapus')
                ->icon('heroicon-o-trash')
                ->outlined()
                ->modalHeading('Hapus kluster pertanyaan ini?')
                ->modalDescription('Template yang memakai kelompok ini akan kembali tanpa kelompok, dan pertanyaannya kehilangan kluster. Laporan kembali dikelompokkan per bagian pertanyaan.'),
        ];
    }
}
