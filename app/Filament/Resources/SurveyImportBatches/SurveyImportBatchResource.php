<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches;

use App\Models\SurveyImportBatch;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use App\Filament\Resources\SurveyImportBatches\Pages\CreateSurveyImportBatch;
use App\Filament\Resources\SurveyImportBatches\Pages\EditSurveyImportBatch;
use App\Filament\Resources\SurveyImportBatches\Pages\ListSurveyImportBatches;
use App\Filament\Resources\SurveyImportBatches\Schemas\SurveyImportBatchForm;
use App\Filament\Resources\SurveyImportBatches\Tables\SurveyImportBatchTable;

class SurveyImportBatchResource extends Resource
{
    protected static ?string $model = SurveyImportBatch::class;
    protected static ?string $navigationLabel = 'Batch Import';
    protected static ?string $modelLabel = 'Batch Import';
    protected static ?string $pluralModelLabel = 'Batch Import';
    protected static string|\UnitEnum|null $navigationGroup = 'Hasil & Distribusi';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';
    protected static ?int $navigationSort = 99;

    

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return SurveyImportBatchForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveyImportBatchTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveyImportBatches::route('/'),
            'create' => CreateSurveyImportBatch::route('/create'),
            'edit' => EditSurveyImportBatch::route('/{record}/edit'),
        ];
    
    }
}
