<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions;

use App\Filament\Resources\AssessmentSessions\Pages\CreateAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\ListAssessmentSessions;
use App\Filament\Resources\AssessmentSessions\Pages\ViewAssessmentSession;
use App\Filament\Resources\AssessmentSessions\RelationManagers\AsesorRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\IssuesRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PelaksanaRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PengawasRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PesertaRelationManager;
use App\Filament\Resources\AssessmentSessions\Schemas\AssessmentSessionForm;
use App\Filament\Resources\AssessmentSessions\Schemas\AssessmentSessionInfolist;
use App\Filament\Resources\AssessmentSessions\Tables\AssessmentSessionTable;
use App\Models\AssessmentSession;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class AssessmentSessionResource extends Resource
{
    protected static ?string $model = AssessmentSession::class;

    protected static ?string $navigationLabel = 'Data Pelaksana Ujian';

    protected static ?string $modelLabel = 'Data Pelaksana Ujian';

    protected static ?string $pluralModelLabel = 'Data Pelaksana Ujian';

    protected static string|\UnitEnum|null $navigationGroup = 'Ujian';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return AssessmentSessionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AssessmentSessionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentSessionTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PesertaRelationManager::class,
            PengawasRelationManager::class,
            PelaksanaRelationManager::class,
            AsesorRelationManager::class,
            IssuesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentSessions::route('/'),
            'create' => CreateAssessmentSession::route('/create'),
            'view' => ViewAssessmentSession::route('/{record}'),
            'edit' => EditAssessmentSession::route('/{record}/edit'),
        ];
    }
}
