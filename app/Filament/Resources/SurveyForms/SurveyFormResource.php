<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms;

use App\Filament\Resources\SurveyForms\Pages\CreateSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\EditSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\ImportSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\ListSurveyForms;
use App\Filament\Resources\SurveyForms\Pages\ViewSurveyForm;
use App\Filament\Resources\SurveyForms\RelationManagers\ActivityLogsRelationManager;
use App\Filament\Resources\SurveyForms\Schemas\SurveyFormForm;
use App\Filament\Resources\SurveyForms\Tables\SurveyFormTable;
use App\Models\SurveyForm;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SurveyFormResource extends Resource
{
    protected static ?string $model = SurveyForm::class;

    protected static ?string $navigationLabel = 'Template Form';

    protected static ?string $modelLabel = 'Template Form';

    protected static ?string $pluralModelLabel = 'Template Form';

    protected static string|\UnitEnum|null $navigationGroup = 'Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return SurveyFormForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveyFormTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ActivityLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveyForms::route('/'),
            'create' => CreateSurveyForm::route('/create'),
            'import' => ImportSurveyForm::route('/import'),
            'view' => ViewSurveyForm::route('/{record}'),
            'edit' => EditSurveyForm::route('/{record}/edit'),
        ];
    }
}
