<?php

namespace App\Filament\Resources\AssessmentSessionMembers\Pages;

use App\Filament\Resources\AssessmentSessionMembers\AssessmentSessionMemberResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssessmentSessionMembers extends ListRecords
{
    protected static string $resource = AssessmentSessionMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
