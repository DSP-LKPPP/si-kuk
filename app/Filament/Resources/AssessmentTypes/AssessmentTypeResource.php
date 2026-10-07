<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentTypes;

use App\Models\AssessmentType;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use App\Filament\Resources\AssessmentTypes\Pages\CreateAssessmentType;
use App\Filament\Resources\AssessmentTypes\Pages\EditAssessmentType;
use App\Filament\Resources\AssessmentTypes\Pages\ListAssessmentTypes;
use App\Filament\Resources\AssessmentTypes\Schemas\AssessmentTypeForm;
use App\Filament\Resources\AssessmentTypes\Tables\AssessmentTypeTable;

class AssessmentTypeResource extends Resource
{
    protected static ?string $model = AssessmentType::class;
    protected static ?string $navigationLabel = 'Jenis Uji Kompetensi';
    protected static ?string $modelLabel = 'Jenis Uji Kompetensi';
    protected static ?string $pluralModelLabel = 'Jenis Uji Kompetensi';
    protected static string|\UnitEnum|null $navigationGroup = 'Uji Kompetensi';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?int $navigationSort = 1;

    

    public static function form(Schema $schema): Schema
    {
        return AssessmentTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentTypeTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentTypes::route('/'),
            'create' => CreateAssessmentType::route('/create'),
            'edit' => EditAssessmentType::route('/{record}/edit'),
        ];
    
    }
}
