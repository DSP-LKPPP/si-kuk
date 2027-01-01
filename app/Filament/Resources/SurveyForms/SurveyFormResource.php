<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms;

use App\Filament\Resources\SurveyForms\Pages\CreateSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\EditSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\ImportSurveyForm;
use App\Filament\Resources\SurveyForms\Pages\ListSurveyForms;
use App\Filament\Resources\SurveyForms\Pages\ViewSurveyForm;
use App\Filament\Resources\SurveyForms\RelationManagers\ActivityLogsRelationManager;
use App\Filament\Resources\SurveyForms\Schemas\SurveyFormForm;
use App\Filament\Resources\SurveyForms\Tables\SurveyFormTable;
use App\Models\SurveyForm;
use App\Support\BackupGoogleForm;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;

class SurveyFormResource extends Resource
{
    protected static ?string $model = SurveyForm::class;

    protected static ?string $navigationLabel = 'Template Kuesioner';

    protected static ?string $modelLabel = 'Template Kuesioner';

    protected static ?string $pluralModelLabel = 'Template Kuesioner';

    protected static string|\UnitEnum|null $navigationGroup = 'Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return SurveyFormForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SurveyFormTable::configure($table);
    }

    /**
     * Google Form cadangan selalu dibuat dari versi yang sedang tayang.
     */
    public static function googleFormAction(): Action
    {
        return Action::make('googleForm')
            ->label('Google Form')
            ->icon('heroicon-o-document-duplicate')
            ->color('gray')
            ->tooltip('Buat Google Form cadangan dari template ini')
            ->visible(fn (SurveyForm $record): bool => $record->versions()->where('status', 'published')->exists())
            ->modalHeading('Buat Google Form cadangan')
            ->modalWidth(Width::TwoExtraLarge)
            ->modalContent(function (SurveyForm $record): View {
                $version = $record->versions()->where('status', 'published')->orderByDesc('version')->firstOrFail();

                return view('filament.resources.survey-forms.modals.google-form', ['version' => $version, 'script' => BackupGoogleForm::script($version)]);
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    public static function getRelations(): array
    {
        return [
            ActivityLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurveyForms::route('/'),
            'create' => CreateSurveyForm::route('/create'),
            'import' => ImportSurveyForm::route('/import'),
            'view' => ViewSurveyForm::route('/{record}'),
            'edit' => EditSurveyForm::route('/{record}/edit'),
        ];
    }
}
