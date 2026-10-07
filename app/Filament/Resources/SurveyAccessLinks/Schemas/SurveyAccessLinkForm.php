<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyAccessLinks\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SurveyAccessLinkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('survey_form_version_id')->label('Form yang digunakan')->relationship('formVersion', 'version')->getOptionLabelFromRecordUsing(fn ($record): string => ($record->form?->name ?? 'Form') . ' — versi ' . $record->version . ' (' . $record->status . ')')->searchable()->preload()->required(),
                Select::make('assessment_session_id')->label('Sesi ujian (opsional)')->relationship('assessmentSession', 'name')->searchable()->preload(),
                Select::make('respondent_type')->label('Dibagikan kepada')->options(['peserta' => 'Peserta', 'pengawas' => 'Pengawas', 'penguji' => 'Asesor / Penguji', 'panitia' => 'Panitia'])->native(false)->required(),
                TextInput::make('label')->label('Nama link')->placeholder('Contoh: Evaluasi peserta — sesi Oktober')->maxLength(255)->required(),
                // Token dibuat otomatis oleh sistem; prefix tidak perlu diisi manual.
                
                Toggle::make('is_active')->label('Aktif')->default(true),
                DateTimePicker::make('expires_at')->label('Kadaluarsa'),
                TextInput::make('max_submissions')->label('Maks. Submission')->numeric(),
        ]);
    
    }
}
