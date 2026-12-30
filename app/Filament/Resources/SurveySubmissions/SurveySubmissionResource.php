<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions;

use App\Filament\Resources\SurveySubmissions\Pages\CreateSurveySubmission;
use App\Filament\Resources\SurveySubmissions\Pages\EditSurveySubmission;
use App\Filament\Resources\SurveySubmissions\Pages\ImportGoogleForm;
use App\Filament\Resources\SurveySubmissions\Pages\ImportSurveyResults;
use App\Filament\Resources\SurveySubmissions\Pages\ListSurveySubmissions;
use App\Filament\Resources\SurveySubmissions\Schemas\SurveySubmissionForm;
use App\Filament\Resources\SurveySubmissions\Tables\SurveySubmissionTable;
use App\Models\SurveySubmission;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SurveySubmissionResource extends Resource
{
    protected static ?string $model = SurveySubmission::class;

    protected static ?string $navigationLabel = 'Hasil Kuesioner';

    protected static ?string $modelLabel = 'Hasil Kuesioner';

    protected static ?string $pluralModelLabel = 'Hasil Kuesioner';

    protected static string|\UnitEnum|null $navigationGroup = 'Hasil & Distribusi';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = 7;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return SurveySubmissionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveySubmissionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveySubmissions::route('/'),
            'import' => ImportSurveyResults::route('/import'),
            'import-google-form' => ImportGoogleForm::route('/import-google-form'),
            'create' => CreateSurveySubmission::route('/create'),
            'edit' => EditSurveySubmission::route('/{record}/edit'),
        ];
    }
}
