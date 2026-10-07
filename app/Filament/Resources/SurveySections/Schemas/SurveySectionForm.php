<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySections\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SurveySectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('survey_form_version_id')->label('Versi Form')->relationship('formVersion', 'version')->searchable()->preload()->required(),
                TextInput::make('code')->label('Kode')->maxLength(255)->required(),
                TextInput::make('title')->label('Judul')->maxLength(255)->required(),
                Textarea::make('description')->label('Deskripsi')->rows(3),
                TextInput::make('sort_order')->label('Urutan')->numeric()->required(),
        ]);
    
    }
}
