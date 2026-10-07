<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentTypes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AssessmentTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                TextInput::make('code')->label('Kode')->maxLength(255)->required(),
                TextInput::make('name')->label('Nama')->maxLength(255)->required(),
                Textarea::make('description')->label('Deskripsi')->rows(3),
                TextInput::make('sort_order')->label('Urutan')->numeric()->required(),
                Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    
    }
}
