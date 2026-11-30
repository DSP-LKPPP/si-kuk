<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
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
        $pelaksanaIds = $session->delivery_mode === 'ujian_daerah'
            ? array_merge($state['pelaksana_ids'] ?? [], $this->assignedAccountMemberIds($session, 'pelaksana'))
            : $this->assignedAccountMemberIds($session, 'pelaksana');
        $pengawasIds = array_merge($state['pengawas_ids'] ?? [], $this->assignedAccountMemberIds($session, 'pengawas'));

        $this->syncAccountMembers($session, 'pelaksana', $pelaksanaIds);
        $this->syncAccountMembers($session, 'pengawas', $pengawasIds);

        $this->record->forms()->whereNotIn('audience', $session->delivery_mode === 'online' ? ['peserta'] : ['peserta', 'pelaksana', 'pengawas'])->update(['is_active' => false]);
    }

    /**
     * @return list<int>
     */
    private function assignedAccountMemberIds(AssessmentSession $session, string $role): array
    {
        return $session->sessionMembers()
            ->where('role', $role)
            ->whereNotNull('assigned_by')
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->map(static fn (mixed $userId): int => (int) $userId)
            ->all();
    }

    /**
     * @param  array<int, int|string>  $userIds
     */
    private function syncAccountMembers(AssessmentSession $session, string $role, array $userIds): void
    {
        $selectedUserIds = collect($userIds)
            ->map(static fn (mixed $userId): int => (int) $userId)
            ->filter()
            ->unique()
            ->values();

        $existingMembers = AssessmentSessionMember::query()
            ->where('assessment_session_id', $session->getKey())
            ->where('role', $role)
            ->whereNotNull('user_id')
            ->get(['id', 'user_id']);

        $membersToRemove = $existingMembers
            ->whereNotIn('user_id', $selectedUserIds->all())
            ->modelKeys();

        if ($membersToRemove !== []) {
            AssessmentSessionMember::query()->whereKey($membersToRemove)->delete();
        }

        $existingUserIds = $existingMembers->pluck('user_id')->map(static fn (mixed $userId): int => (int) $userId);

        foreach ($selectedUserIds->diff($existingUserIds) as $userId) {
            $session->members()->attach($userId, [
                'role' => $role,
                'assigned_by' => auth()->id(),
            ]);
        }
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
