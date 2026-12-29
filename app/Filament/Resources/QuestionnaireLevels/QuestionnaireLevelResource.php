<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireLevels;

use App\Filament\Resources\QuestionnaireLevels\Pages\CreateQuestionnaireLevel;
use App\Filament\Resources\QuestionnaireLevels\Pages\EditQuestionnaireLevel;
use App\Filament\Resources\QuestionnaireLevels\Pages\ListQuestionnaireLevels;
use App\Filament\Resources\QuestionnaireLevels\Schemas\QuestionnaireLevelForm;
use App\Filament\Resources\QuestionnaireLevels\Tables\QuestionnaireLevelTable;
use App\Models\QuestionnaireLevel;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class QuestionnaireLevelResource extends Resource
{
    protected static ?string $model = QuestionnaireLevel::class;

    protected static ?string $navigationLabel = 'Level Kuesioner';

    /** Ditentukan otomatis dari skema ujian, jadi tidak perlu dikelola dari menu. */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'Level Kuesioner';

    protected static ?string $pluralModelLabel = 'Level Kuesioner';

    protected static string|\UnitEnum|null $navigationGroup = 'Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3-bottom-left';

    protected static ?int $navigationSort = 21;

    public static function form(Schema $schema): Schema
    {
        return QuestionnaireLevelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuestionnaireLevelTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestionnaireLevels::route('/'), 'create' => CreateQuestionnaireLevel::route('/create'), 'edit' => EditQuestionnaireLevel::route('/{record}/edit')];
    }
}
