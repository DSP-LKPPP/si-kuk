<?php

namespace App\Filament\Resources\SurveyFormActivityLogs;

use App\Filament\Resources\SurveyFormActivityLogs\Pages\ListSurveyFormActivityLogs;
use App\Filament\Resources\SurveyFormActivityLogs\Tables\SurveyFormActivityLogTable;
use App\Models\SurveyFormActivityLog;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SurveyFormActivityLogResource extends Resource
{
    protected static ?string $model = SurveyFormActivityLog::class;

    protected static ?string $navigationLabel = 'Riwayat Perubahan Template';

    protected static ?string $modelLabel = 'Riwayat Perubahan Template';

    protected static ?string $pluralModelLabel = 'Riwayat Perubahan Template';

    protected static string|\UnitEnum|null $navigationGroup = 'Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasAnyRole(['admin', 'super_admin']);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return SurveyFormActivityLogTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->visibleTo($user)
            ->with(['assessmentSession', 'surveyForm'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveyFormActivityLogs::route('/'),
        ];
    }
}
