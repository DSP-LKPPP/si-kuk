<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentLevels\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AssessmentLevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('assessment_type_id')->label('Jenis')->relationship('assessmentType', 'name')->searchable()->preload(),
                TextInput::make('code')->label('Kode')->maxLength(255)->required(),
                TextInput::make('name')->label('Nama')->maxLength(255)->required(),
                TextInput::make('sort_order')->label('Urutan')->numeric()->required(),
                Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    
    }
}
