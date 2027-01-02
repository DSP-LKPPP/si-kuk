<?php

namespace App\Filament\Resources\AssessmentSessionMembers\Pages;

use App\Filament\Resources\AssessmentSessionMembers\AssessmentSessionMemberResource;
use App\Models\AssessmentSessionMember;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListAssessmentSessionMembers extends ListRecords
{
    protected static string $resource = AssessmentSessionMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * Bawaan Filament memuat semua baris hanya untuk memeriksa mana yang boleh dipilih.
     *
     * @return array<int, string>
     */
    public function getAllSelectableTableRecordKeys(): array
    {
        return $this->selectableMembers()->toBase()->pluck('assessment_session_members.id')->map(strval(...))->all();
    }

    public function getAllSelectableTableRecordsCount(): int
    {
        return $this->selectableMembers()->count();
    }

    /**
     * @return Builder<AssessmentSessionMember>
     */
    private function selectableMembers(): Builder
    {
        return $this->getFilteredTableQuery()->manuallyManaged();
    }
}
