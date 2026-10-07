<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyOptions;

use App\Models\SurveyOption;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use App\Filament\Resources\SurveyOptions\Pages\CreateSurveyOption;
use App\Filament\Resources\SurveyOptions\Pages\EditSurveyOption;
use App\Filament\Resources\SurveyOptions\Pages\ListSurveyOptions;
use App\Filament\Resources\SurveyOptions\Schemas\SurveyOptionForm;
use App\Filament\Resources\SurveyOptions\Tables\SurveyOptionTable;

class SurveyOptionResource extends Resource
{
    protected static ?string $model = SurveyOption::class;
    protected static ?string $navigationLabel = 'Pilihan Jawaban';
    protected static ?string $modelLabel = 'Pilihan Jawaban';
    protected static ?string $pluralModelLabel = 'Pilihan Jawaban';
    protected static string|\UnitEnum|null $navigationGroup = 'Survei';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';
    protected static ?int $navigationSort = 5;

    

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return SurveyOptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveyOptionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveyOptions::route('/'),
            'create' => CreateSurveyOption::route('/create'),
            'edit' => EditSurveyOption::route('/{record}/edit'),
        ];
    
    }
}
