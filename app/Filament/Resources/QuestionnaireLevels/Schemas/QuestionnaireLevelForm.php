<?php
namespace App\Filament\Resources\QuestionnaireLevels\Schemas;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class QuestionnaireLevelForm { public static function configure(Schema $schema): Schema { return $schema->components([TextInput::make('code')->label('Kode')->required()->maxLength(80), TextInput::make('name')->label('Nama Level')->required()->maxLength(255), TextInput::make('sort_order')->label('Urutan')->numeric()->default(0), Toggle::make('is_active')->label('Aktif')->default(true)]); } }
