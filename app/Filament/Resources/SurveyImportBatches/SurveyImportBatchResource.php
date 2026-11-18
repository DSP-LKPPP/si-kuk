<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches;

use App\Filament\Resources\SurveyImportBatches\Pages\ListSurveyImportBatches;
use App\Filament\Resources\SurveyImportBatches\Pages\ViewSurveyImportBatch;
use App\Filament\Resources\SurveyImportBatches\Schemas\SurveyImportBatchForm;
use App\Filament\Resources\SurveyImportBatches\Tables\SurveyImportBatchTable;
use App\Models\SurveyImportBatch;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SurveyImportBatchResource extends Resource
{
    protected static ?string $model = SurveyImportBatch::class;

    protected static ?string $navigationLabel = 'Riwayat Import';

    protected static ?string $modelLabel = 'Riwayat Import';

    protected static ?string $pluralModelLabel = 'Riwayat Import';

    protected static string|\UnitEnum|null $navigationGroup = 'Hasil & Distribusi';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 3;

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
            'view' => ViewSurveyImportBatch::route('/{record}'),
        ];

    }
}
