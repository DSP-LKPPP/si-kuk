<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyOptions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SurveyOptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('survey_question_id')->label('Pertanyaan')->relationship('question', 'label')->searchable()->preload()->required(),
                TextInput::make('value')->label('Nilai')->maxLength(255)->required(),
                TextInput::make('label')->label('Label')->maxLength(255)->required(),
                TextInput::make('sort_order')->label('Urutan')->numeric()->required(),
                Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    
    }
}
