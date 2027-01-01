<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyFormVersions;

use App\Filament\Resources\SurveyFormVersions\Pages\CreateSurveyFormVersion;
use App\Filament\Resources\SurveyFormVersions\Pages\EditSurveyFormVersion;
use App\Filament\Resources\SurveyFormVersions\Pages\ListSurveyFormVersions;
use App\Filament\Resources\SurveyFormVersions\Schemas\SurveyFormVersionForm;
use App\Filament\Resources\SurveyFormVersions\Tables\SurveyFormVersionTable;
use App\Models\SurveyFormVersion;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SurveyFormVersionResource extends Resource
{
    protected static ?string $model = SurveyFormVersion::class;

    protected static ?string $navigationLabel = 'Versi Template Kuesioner';

    protected static ?string $modelLabel = 'Versi Template Kuesioner';

    protected static ?string $pluralModelLabel = 'Versi Template Kuesioner';

    protected static string|\UnitEnum|null $navigationGroup = 'Survei';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return SurveyFormVersionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveyFormVersionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveyFormVersions::route('/'),
            'create' => CreateSurveyFormVersion::route('/create'),
            'edit' => EditSurveyFormVersion::route('/{record}/edit'),
        ];

    }
}
