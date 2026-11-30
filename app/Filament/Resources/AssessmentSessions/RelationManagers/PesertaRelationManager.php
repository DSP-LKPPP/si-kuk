<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

class PesertaRelationManager extends SessionRespondentRelationManager
{
    protected static ?string $title = 'Peserta';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-user-group';

    protected static string $respondentType = 'peserta';

    protected static string $respondentLabel = 'Peserta';
}
