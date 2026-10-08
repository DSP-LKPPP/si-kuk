<?php

declare(strict_types=1);
namespace App\Filament\Resources\QuestionnaireTypes\Schemas;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class QuestionnaireTypeForm { public static function configure(Schema $schema): Schema { return $schema->components([TextInput::make('code')->label('Kode')->required()->maxLength(80), TextInput::make('name')->label('Nama')->required()->maxLength(255), Textarea::make('description')->label('Deskripsi')->rows(3), Toggle::make('is_active')->label('Aktif')->default(true)]); } }
