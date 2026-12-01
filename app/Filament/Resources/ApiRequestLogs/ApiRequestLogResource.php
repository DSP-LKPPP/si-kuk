<?php

declare(strict_types=1);

namespace App\Filament\Resources\ApiRequestLogs;

use App\Filament\Resources\ApiRequestLogs\Pages\ManageApiRequestLogs;
use App\Filament\Resources\ApiRequestLogs\Tables\ApiRequestLogTable;
use App\Integrations\Monitoring\Models\ApiRequestLog;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApiRequestLogResource extends Resource
{
    protected static ?string $model = ApiRequestLog::class;

    protected static ?string $navigationLabel = 'Monitoring API';

    protected static ?string $modelLabel = 'Permintaan API';

    protected static ?string $pluralModelLabel = 'Permintaan API';

    protected static string|\UnitEnum|null $navigationGroup = 'Monitoring';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 1;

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
        return ApiRequestLogTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User || ! $user->hasAnyRole(['admin', 'super_admin'])) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->with('provider')
            ->orderByDesc('requested_at')
            ->orderByDesc('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageApiRequestLogs::route('/'),
        ];
    }
}
