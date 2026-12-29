<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Models\AssessmentSession;
use Illuminate\Database\Eloquent\Model;

class AsesorRelationManager extends SessionRespondentRelationManager
{
    protected static ?string $title = 'Asesor';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-academic-cap';

    protected static string $respondentType = 'asesor';

    protected static string $respondentLabel = 'Asesor';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof AssessmentSession
            && $ownerRecord->allowsAudience(static::$respondentType)
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }
}
