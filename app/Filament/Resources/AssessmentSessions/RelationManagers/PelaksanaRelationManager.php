<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

class PelaksanaRelationManager extends SessionRespondentRelationManager
{
    protected static ?string $title = 'Penyelenggara';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-building-office-2';

    protected static string $respondentType = 'pelaksana';

    protected static string $respondentLabel = 'Penyelenggara';
}
