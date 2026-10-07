<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Services\SurveyFormBuilder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSurveyForm extends EditRecord
{
    protected static string $resource = SurveyFormResource::class;

    protected array $builderSections = [];

    protected array $originalBuilderContent = [];

    protected bool $builderContentChanged = false;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['builder_sections'] = SurveyFormBuilder::loadSections($this->record);
        $this->originalBuilderContent = $this->normalizeBuilderContent($data['builder_sections']);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->builderSections = $data['builder_sections'] ?? [];
        $this->builderContentChanged = $this->normalizeBuilderContent($this->builderSections) !== $this->originalBuilderContent;
        unset($data['builder_sections']);

        return $data;
    }

    protected function afterSave(): void
    {
        if (! $this->builderContentChanged) {
            return;
        }

        SurveyFormBuilder::saveSections($this->record, $this->builderSections);
        $this->builderSections = SurveyFormBuilder::loadSections($this->record);
        $this->data['builder_sections'] = $this->builderSections;
        $this->originalBuilderContent = $this->normalizeBuilderContent($this->builderSections);
        $this->builderContentChanged = false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publishForm')
                ->label('Publikasikan form')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Publikasikan form ini?')
                ->modalDescription('Versi yang dipublikasikan dapat digunakan kembali pada sesi ujian. Jika pertanyaan diubah setelah publikasi, perubahan akan disimpan sebagai versi draf baru.')
                ->visible(fn (): bool => $this->record->versions()->exists())
                ->action(function (): void {
                    $version = $this->record->versions()->orderByDesc('version')->first();

                    if (! $version) {
                        Notification::make()->title('Belum ada pertanyaan')->body('Tambahkan minimal satu pertanyaan lalu simpan terlebih dahulu.')->warning()->send();
                        return;
                    }

                    $version->update([
                        'status' => 'published',
                        'published_at' => now(),
                        'published_by' => auth()->id(),
                    ]);

                    Notification::make()->title('Form berhasil dipublikasikan')->body('Form ini sekarang siap dipilih untuk sesi ujian.')->success()->send();
                }),
        ];
    }

    private function normalizeBuilderContent(array $sections): array
    {
        return array_values(array_map(static function (array $section): array {
            return [
                'title' => trim((string) ($section['title'] ?? '')),
                'description' => trim((string) ($section['description'] ?? '')),
                'questions' => array_values(array_map(static function (array $question): array {
                    $options = array_values(array_map(
                        static fn (array $option): string => trim((string) ($option['label'] ?? '')),
                        $question['options'] ?? [],
                    ));

                    return [
                        'label' => trim((string) ($question['label'] ?? '')),
                        'type' => (string) ($question['type'] ?? 'text'),
                        'help_text' => trim((string) ($question['help_text'] ?? '')),
                        'config' => $question['config'] ?? [],
                        'is_required' => (bool) ($question['is_required'] ?? false),
                        'options' => $options,
                    ];
                }, $section['questions'] ?? [])),
            ];
        }, $sections));
    }
}
