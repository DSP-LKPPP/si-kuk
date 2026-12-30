<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Support\RespondentType;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\Locked;

class EditAssessmentSession extends EditRecord
{
    protected static string $resource = AssessmentSessionResource::class;

    /** @var array<string, list<int>> petugas per peran saat formulir dibuka */
    #[Locked]
    public array $loadedStaffIds = [];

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
        foreach (RespondentType::ASSIGNED_STAFF as $role) {
            $data[$role.'_ids'] = $this->loadedStaffIds[$role] = $this->record->staff($role)->pluck('users.id')->all();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['pelaksana_ids'], $data['pengawas_ids'], $data['asesor_ids']);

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

        foreach (RespondentType::ASSIGNED_STAFF as $role) {
            // Pilihan yang disembunyikan tidak mengubah penugasan.
            if (array_key_exists($role.'_ids', $state)) {
                $this->syncStaff($session, $role, $state[$role.'_ids'] ?? []);
            }
        }

        $this->record->forms()->whereNotIn('audience', $session->allowedAudiences())->update(['is_active' => false]);
    }

    /**
     * Hanya petugas yang tampil saat formulir dibuka yang dapat dilepas, sehingga petugas yang
     * ditambahkan dari tab lain selama formulir terbuka tetap aman. Petugas dari PPSDM tidak dilepas.
     *
     * @param  array<int, int|string>  $selectedIds
     */
    private function syncStaff(AssessmentSession $session, string $role, array $selectedIds): void
    {
        $selectedIds = array_map(intval(...), $selectedIds);
        $removedIds = array_diff($this->loadedStaffIds[$role] ?? [], $selectedIds);

        if ($removedIds !== []) {
            $session->sessionMembers()->where('role', $role)->whereIn('user_id', $removedIds)->get()
                ->reject(fn (AssessmentSessionMember $member): bool => $member->isManagedByMetabase())
                ->each->delete();
        }

        $session->assignStaff($role, $selectedIds, auth()->id());
        $this->loadedStaffIds[$role] = $session->staff($role)->pluck('users.id')->all();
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
