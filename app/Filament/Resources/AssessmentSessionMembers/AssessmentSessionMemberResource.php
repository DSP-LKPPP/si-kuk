<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessionMembers;

use App\Filament\Resources\AssessmentSessionMembers\Pages\CreateAssessmentSessionMember;
use App\Filament\Resources\AssessmentSessionMembers\Pages\EditAssessmentSessionMember;
use App\Filament\Resources\AssessmentSessionMembers\Pages\ListAssessmentSessionMembers;
use App\Filament\Resources\AssessmentSessionMembers\Schemas\AssessmentSessionMemberForm;
use App\Filament\Resources\AssessmentSessionMembers\Tables\AssessmentSessionMembersTable;
use App\Models\AssessmentSessionMember;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AssessmentSessionMemberResource extends Resource
{
    protected static ?string $model = AssessmentSessionMember::class;

    protected static ?string $navigationLabel = 'Peserta Ujian';

    protected static ?string $modelLabel = 'Peserta Ujian';

    protected static ?string $pluralModelLabel = 'Peserta Ujian';

    protected static string|\UnitEnum|null $navigationGroup = 'Ujian';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 2;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return AssessmentSessionMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentSessionMembersTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', 'peserta');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentSessionMembers::route('/'),
            'create' => CreateAssessmentSessionMember::route('/create'),
            'edit' => EditAssessmentSessionMember::route('/{record}/edit'),
        ];
    }
}
