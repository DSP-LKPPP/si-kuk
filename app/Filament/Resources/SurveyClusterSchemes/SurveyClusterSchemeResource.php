<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes;

use App\Filament\Resources\SurveyClusterSchemes\Pages\CreateSurveyClusterScheme;
use App\Filament\Resources\SurveyClusterSchemes\Pages\EditSurveyClusterScheme;
use App\Filament\Resources\SurveyClusterSchemes\Pages\ListSurveyClusterSchemes;
use App\Filament\Resources\SurveyClusterSchemes\Pages\ViewSurveyClusterScheme;
use App\Filament\Resources\SurveyClusterSchemes\Schemas\SurveyClusterSchemeForm;
use App\Filament\Resources\SurveyClusterSchemes\Tables\SurveyClusterSchemeTable;
use App\Models\SurveyClusterScheme;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SurveyClusterSchemeResource extends Resource
{
    protected static ?string $model = SurveyClusterScheme::class;

    protected static ?string $navigationLabel = 'Kluster Pertanyaan';

    protected static ?string $modelLabel = 'Kluster Pertanyaan';

    protected static ?string $pluralModelLabel = 'Kluster Pertanyaan';

    protected static string|\UnitEnum|null $navigationGroup = 'Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 22;

    public static function form(Schema $schema): Schema
    {
        return SurveyClusterSchemeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveyClusterSchemeTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveyClusterSchemes::route('/'),
            'create' => CreateSurveyClusterScheme::route('/create'),
            'view' => ViewSurveyClusterScheme::route('/{record}'),
            'edit' => EditSurveyClusterScheme::route('/{record}/edit'),
        ];
    }
}
