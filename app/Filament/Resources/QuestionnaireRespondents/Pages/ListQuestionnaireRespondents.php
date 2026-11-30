<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireRespondents\Pages;

use App\Filament\Resources\QuestionnaireRespondents\QuestionnaireRespondentResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListQuestionnaireRespondents extends ListRecords
{
    protected static string $resource = QuestionnaireRespondentResource::class;

    public function getTabs(): array
    {
        return [
            'peserta' => Tab::make('Peserta')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('survey_submissions.respondent_type', 'peserta')),
            'pengawas' => Tab::make('Pengawas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('survey_submissions.respondent_type', 'pengawas')),
            'penyelenggara' => Tab::make('Penyelenggara')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('survey_submissions.respondent_type', 'pelaksana')),
        ];
    }
}
