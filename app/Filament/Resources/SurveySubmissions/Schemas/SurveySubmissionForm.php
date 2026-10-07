<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SurveySubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('survey_form_version_id')->label('Versi Form')->relationship('formVersion', 'version')->searchable()->preload() ->required(),
            Select::make('assessment_session_id')->label('Sesi')->relationship('assessmentSession', 'name')->searchable()->preload(),
            Select::make('survey_access_link_id')->label('Link Akses')->relationship('accessLink', 'label')->searchable()->preload(),
            Select::make('user_id')->label('User')->relationship('user', 'name')->searchable()->preload(),
            TextInput::make('respondent_type')->label('Tipe Responden')->maxLength(255) ->required(),
            TextInput::make('respondent_name')->label('Nama Responden')->maxLength(255),
            TextInput::make('respondent_email')->label('Email Responden')->maxLength(255),
            TextInput::make('status')->label('Status')->maxLength(255) ->required(),
            TextInput::make('completion_percentage')->label('Kelengkapan (%)')->numeric(),
            DateTimePicker::make('started_at')->label('Mulai'),
            DateTimePicker::make('submitted_at')->label('Dikirim'),
        ]);
    
    }
}
