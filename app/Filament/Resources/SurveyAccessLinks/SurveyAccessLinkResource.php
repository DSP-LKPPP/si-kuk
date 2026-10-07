<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyAccessLinks;

use App\Models\SurveyAccessLink;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use App\Filament\Resources\SurveyAccessLinks\Pages\CreateSurveyAccessLink;
use App\Filament\Resources\SurveyAccessLinks\Pages\EditSurveyAccessLink;
use App\Filament\Resources\SurveyAccessLinks\Pages\ListSurveyAccessLinks;
use App\Filament\Resources\SurveyAccessLinks\Schemas\SurveyAccessLinkForm;
use App\Filament\Resources\SurveyAccessLinks\Tables\SurveyAccessLinkTable;

class SurveyAccessLinkResource extends Resource
{
    protected static ?string $model = SurveyAccessLink::class;
    protected static ?string $navigationLabel = 'Link Form';
    protected static ?string $modelLabel = 'Link Form';
    protected static ?string $pluralModelLabel = 'Link Form';
    protected static string|\UnitEnum|null $navigationGroup = 'Hasil & Distribusi';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';
    protected static ?int $navigationSort = 6;

    

    public static function form(Schema $schema): Schema
    {
        return SurveyAccessLinkForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveyAccessLinkTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveyAccessLinks::route('/'),
            'create' => CreateSurveyAccessLink::route('/create'),
            'edit' => EditSurveyAccessLink::route('/{record}/edit'),
        ];
    
    }
}
