<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyQuestions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SurveyQuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('survey_section_id')->label('Bagian')->relationship('section', 'title')->searchable()->preload()->required(),
                TextInput::make('code')->label('Kode')->maxLength(255)->required(),
                TextInput::make('type')->label('Tipe')->maxLength(255)->required(),
                Textarea::make('label')->label('Pertanyaan')->rows(3)->required(),
                Textarea::make('help_text')->label('Bantuan')->rows(3),
                Toggle::make('is_required')->label('Wajib')->default(true),
                Toggle::make('is_active')->label('Aktif')->default(true),
                TextInput::make('sort_order')->label('Urutan')->numeric()->required(),
        ]);
    
    }
}
