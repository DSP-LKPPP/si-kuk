<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireTypes\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class QuestionnaireTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama Jenis Kuesioner')
                ->placeholder('Contoh: Kuesioner Uji Kompetensi')
                ->required()
                ->maxLength(255),
            TextInput::make('code')
                ->label('Kode')
                ->placeholder('Contoh: uji_kompetensi')
                ->required()
                ->maxLength(80)
                ->unique(ignoreRecord: true),
            Textarea::make('description')
                ->label('Deskripsi')
                ->placeholder('Jelaskan fungsi atau ruang lingkup jenis kuesioner ini.')
                ->rows(3)
                ->maxLength(5000)
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true)
                ->helperText('Jenis yang nonaktif tidak ditampilkan sebagai pilihan pada Program Ujian.'),
        ])->columns(2);
    }
}
