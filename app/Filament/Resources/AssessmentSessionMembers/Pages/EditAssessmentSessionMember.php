<?php

namespace App\Filament\Resources\AssessmentSessionMembers\Pages;

use App\Filament\Resources\AssessmentSessionMembers\AssessmentSessionMemberResource;
use App\Models\AssessmentSessionMember;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentSessionMember extends EditRecord
{
    protected static string $resource = AssessmentSessionMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (AssessmentSessionMember $record): bool => $record->isManagedByMetabase()),
        ];
    }
}
