<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentLevels;

use App\Models\AssessmentLevel;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use App\Filament\Resources\AssessmentLevels\Pages\CreateAssessmentLevel;
use App\Filament\Resources\AssessmentLevels\Pages\EditAssessmentLevel;
use App\Filament\Resources\AssessmentLevels\Pages\ListAssessmentLevels;
use App\Filament\Resources\AssessmentLevels\Schemas\AssessmentLevelForm;
use App\Filament\Resources\AssessmentLevels\Tables\AssessmentLevelTable;

class AssessmentLevelResource extends Resource
{
    protected static ?string $model = AssessmentLevel::class;
    protected static ?string $navigationLabel = 'Level Uji Kompetensi';
    protected static ?string $modelLabel = 'Level Uji Kompetensi';
    protected static ?string $pluralModelLabel = 'Level Uji Kompetensi';
    protected static string|\UnitEnum|null $navigationGroup = 'Uji Kompetensi';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3-bottom-left';
    protected static ?int $navigationSort = 2;

    

    public static function form(Schema $schema): Schema
    {
        return AssessmentLevelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentLevelTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentLevels::route('/'),
            'create' => CreateAssessmentLevel::route('/create'),
            'edit' => EditAssessmentLevel::route('/{record}/edit'),
        ];
    
    }
}
