<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentSession;
use App\Models\SurveyForm;
use App\Services\SurveyFormBuilder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class EditSurveyForm extends Page
{
    protected static string $resource = SurveyFormResource::class;

    protected string $view = 'filament.resources.survey-forms.pages.edit-survey-form';

    protected static ?string $title = 'Ubah Template Form';

    public SurveyForm $record;

    public function mount(SurveyForm $record): void
    {
        $this->record = $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publishForm')
                ->label('Publikasikan')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->versions()->exists())
                ->action(function (): void {
                    $version = $this->record->versions()->orderByDesc('version')->first();
                    if (! $version) {
                        Notification::make()->title('Belum ada versi template')->warning()->send();

                        return;
                    }
                    $version->update([
                        'status' => 'published',
                        'published_at' => now(),
                        'published_by' => auth()->id(),
                    ]);
                    Notification::make()->title('Template berhasil dipublikasikan')->success()->send();
                }),
        ];
    }

    public function getViewData(): array
    {
        return [
            'programs' => AssessmentSession::query()->with(['questionnaireType', 'questionnaireLevel'])
                ->orderByDesc('starts_at')->orderByDesc('id')
                ->get(['id', 'name', 'code', 'delivery_mode', 'status', 'questionnaire_type_id', 'questionnaire_level_id'])
                ->map(fn (AssessmentSession $program): array => [
                    'id' => $program->id, 'name' => $program->name, 'code' => $program->code,
                    'delivery_mode' => $program->delivery_mode, 'status' => $program->status,
                    'type' => $program->questionnaireType?->name, 'level' => $program->questionnaireLevel?->name,
                ])->all(),
            'initialSections' => SurveyFormBuilder::loadSections($this->record),
            'form' => $this->record,
            'mode' => 'edit',
        ];
    }
}
