<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireLevels\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class QuestionnaireLevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama Level Kuesioner')
                ->placeholder('Contoh: Level 1')
                ->required()
                ->maxLength(255),
            TextInput::make('code')
                ->label('Kode')
                ->placeholder('Contoh: level_1')
                ->required()
                ->maxLength(80)
                ->unique(ignoreRecord: true),
            TextInput::make('sort_order')
                ->label('Urutan')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->helperText('Menentukan urutan level pada pilihan dan tabel.'),
            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true)
                ->helperText('Level yang nonaktif tidak ditawarkan untuk Program Ujian baru.'),
        ])->columns(2);
    }
}
