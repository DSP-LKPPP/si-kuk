<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireTypes;

use App\Filament\Resources\QuestionnaireTypes\Pages\CreateQuestionnaireType;
use App\Filament\Resources\QuestionnaireTypes\Pages\EditQuestionnaireType;
use App\Filament\Resources\QuestionnaireTypes\Pages\ListQuestionnaireTypes;
use App\Filament\Resources\QuestionnaireTypes\Schemas\QuestionnaireTypeForm;
use App\Filament\Resources\QuestionnaireTypes\Tables\QuestionnaireTypeTable;
use App\Models\QuestionnaireType;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class QuestionnaireTypeResource extends Resource
{
    protected static ?string $model = QuestionnaireType::class;

    protected static ?string $navigationLabel = 'Jenis Kuesioner';

    /** Ditentukan otomatis dari skema ujian, jadi tidak perlu dikelola dari menu. */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'Jenis Kuesioner';

    protected static ?string $pluralModelLabel = 'Jenis Kuesioner';

    protected static string|\UnitEnum|null $navigationGroup = 'Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return QuestionnaireTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuestionnaireTypeTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestionnaireTypes::route('/'), 'create' => CreateQuestionnaireType::route('/create'), 'edit' => EditQuestionnaireType::route('/{record}/edit')];
    }
}
