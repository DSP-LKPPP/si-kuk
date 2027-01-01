<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySections;

use App\Filament\Resources\SurveySections\Pages\CreateSurveySection;
use App\Filament\Resources\SurveySections\Pages\EditSurveySection;
use App\Filament\Resources\SurveySections\Pages\ListSurveySections;
use App\Filament\Resources\SurveySections\Schemas\SurveySectionForm;
use App\Filament\Resources\SurveySections\Tables\SurveySectionTable;
use App\Models\SurveySection;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SurveySectionResource extends Resource
{
    protected static ?string $model = SurveySection::class;

    protected static ?string $navigationLabel = 'Bagian Template Kuesioner';

    protected static ?string $modelLabel = 'Bagian Template Kuesioner';

    protected static ?string $pluralModelLabel = 'Bagian Template Kuesioner';

    protected static string|\UnitEnum|null $navigationGroup = 'Survei';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return SurveySectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveySectionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveySections::route('/'),
            'create' => CreateSurveySection::route('/create'),
            'edit' => EditSurveySection::route('/{record}/edit'),
        ];

    }
}
