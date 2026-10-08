<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyFormVersions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SurveyFormVersionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('survey_form_id')->label('Template Form')->relationship('form', 'name')->searchable()->preload()->required(),
                TextInput::make('version')->label('Versi')->numeric()->required(),
                TextInput::make('status')->label('Status')->maxLength(255)->required(),
                DateTimePicker::make('published_at')->label('Dipublikasikan'),
                Select::make('published_by')->label('Dipublikasikan Oleh')->relationship('publisher', 'name')->searchable()->preload(),
                Textarea::make('change_summary')->label('Ringkasan Perubahan')->rows(3),
        ]);
    
    }
}
