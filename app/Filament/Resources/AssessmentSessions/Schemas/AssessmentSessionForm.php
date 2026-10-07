<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AssessmentSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('assessment_level_id')->label('Level')->relationship('assessmentLevel', 'name')->searchable()->preload() ->required(),
            TextInput::make('code')->label('Kode')->maxLength(255) ->required(),
            TextInput::make('name')->label('Nama')->maxLength(255) ->required(),
            TextInput::make('status')->label('Status')->maxLength(255) ->required(),
            DateTimePicker::make('starts_at')->label('Mulai'),
            DateTimePicker::make('ends_at')->label('Selesai'),
        ]);
    
    }
}
