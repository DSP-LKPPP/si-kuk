<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

class PengawasRelationManager extends SessionRespondentRelationManager
{
    protected static ?string $title = 'Pengawas';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-shield-check';

    protected static string $respondentType = 'pengawas';

    protected static string $respondentLabel = 'Pengawas';
}
