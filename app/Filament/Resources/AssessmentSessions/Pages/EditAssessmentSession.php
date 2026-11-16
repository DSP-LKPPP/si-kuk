<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Models\AssessmentSession;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentSession extends EditRecord
{
    protected static string $resource = AssessmentSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('Mode Pratinjau')
                ->icon('heroicon-o-eye'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['code'] = AssessmentSession::uniqueCodeFromName($this->record->name, $this->record->getKey());
        $data['pelaksana_ids'] = $this->record->pelaksana()->pluck('users.id')->all();
        $data['pengawas_ids'] = $this->record->pengawas()->pluck('users.id')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['pelaksana_ids'], $data['pengawas_ids']);

        if (isset($data['present_participants']) && $data['present_participants'] !== $this->record->present_participants) {
            $data['attendance_recorded_by'] = auth()->id();
            $data['attendance_recorded_at'] = now();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $state = $this->form->getState();
        $session = $this->record;
        $session->members()->wherePivotIn('role', ['pelaksana', 'pengawas'])->detach();

        if ($session->delivery_mode === 'ujian_daerah') {
            foreach (($state['pelaksana_ids'] ?? []) as $userId) {
                $session->members()->attach((int) $userId, ['role' => 'pelaksana', 'assigned_by' => auth()->id()]);
            }
        }

        foreach (($state['pengawas_ids'] ?? []) as $userId) {
            $session->members()->attach((int) $userId, ['role' => 'pengawas', 'assigned_by' => auth()->id()]);
        }

        $this->record->forms()->whereNotIn('audience', $session->delivery_mode === 'online' ? ['peserta'] : ['peserta', 'pelaksana', 'pengawas'])->update(['is_active' => false]);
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
        return 'heroicon-o-clipboard-document-list';
    }

    public function getTitle(): string
    {
        return 'Data Pelaksana · '.$this->record->name;
    }
}
