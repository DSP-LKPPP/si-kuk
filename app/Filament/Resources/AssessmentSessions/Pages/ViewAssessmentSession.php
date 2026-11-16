<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Models\AssessmentSession;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAssessmentSession extends ViewRecord
{
    protected static string $resource = AssessmentSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Ubah Jadwal & Ringkasan')
                ->icon('heroicon-o-pencil-square'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['code'] = AssessmentSession::uniqueCodeFromName($this->record->name, $this->record->getKey());
        $data['pelaksana_ids'] = $this->record->pelaksana()->pluck('users.id')->all();
        $data['pengawas_ids'] = $this->record->pengawas()->pluck('users.id')->all();

        return $data;
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Ringkasan';
    }

    public function getContentTabIcon(): ?string
    {
        return 'heroicon-o-calendar-days';
    }

    public function getTitle(): string
    {
        return 'Detail Kalender · '.$this->record->name;
    }
}
