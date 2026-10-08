<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions;

use App\Models\AssessmentSession;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use App\Filament\Resources\AssessmentSessions\Pages\CreateAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\ListAssessmentSessions;
use App\Filament\Resources\AssessmentSessions\Schemas\AssessmentSessionForm;
use App\Filament\Resources\AssessmentSessions\Tables\AssessmentSessionTable;

class AssessmentSessionResource extends Resource
{
    protected static ?string $model = AssessmentSession::class;
    protected static ?string $navigationLabel = 'Program Uji Kompetensi';
    protected static ?string $modelLabel = 'Program Uji Kompetensi';
    protected static ?string $pluralModelLabel = 'Program Uji Kompetensi';
    protected static string|\UnitEnum|null $navigationGroup = 'Uji Kompetensi';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?int $navigationSort = 3;

    

    public static function form(Schema $schema): Schema
    {
        return AssessmentSessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentSessionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentSessions::route('/'),
            'create' => CreateAssessmentSession::route('/create'),
            'edit' => EditAssessmentSession::route('/{record}/edit'),
        ];
    
    }
}
