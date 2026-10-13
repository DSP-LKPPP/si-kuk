<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Persists the Google-Forms-style editor state into the existing version/section/question schema.
 * Internal codes and ordering are generated automatically and are never shown to form authors.
 */
class SurveyFormBuilder
{
    public static function loadSections(SurveyForm $form): array
    {
        $version = $form->versions()->orderByDesc('version')->first();

        if (! $version) {
            return [];
        }

        return $version->sections()
            ->with(['questions.options'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (SurveySection $section): array => [
                'id' => $section->id,
                'title' => $section->title,
                'description' => self::cleanRichText((string) ($section->description ?? '')),
                'questions' => $section->questions
                    ->where('is_active', true)
                    ->sortBy('sort_order')
                    ->values()
                    ->map(fn (SurveyQuestion $question): array => [
                        'id' => $question->id,
                        'label' => self::cleanRichText((string) $question->label),
                        'type' => $question->type,
                        'help_text' => self::cleanRichText((string) ($question->help_text ?? '')),
                        'config' => $question->config ?? [],
                        'is_required' => $question->is_required,
                        'options' => $question->options
                            ->where('is_active', true)
                            ->sortBy('sort_order')
                            ->values()
                            ->map(fn ($option): array => [
                                'id' => $option->id,
                                'label' => $option->label,
                            ])->all(),
                    ])->all(),
            ])->all();
    }

    public static function saveSections(SurveyForm $form, array $sections): void
    {
        DB::transaction(function () use ($form, $sections): void {
            $latestVersion = $form->versions()->orderByDesc('version')->first();
            $createNewVersion = ! $latestVersion || $latestVersion->status !== 'draft';

            if ($createNewVersion) {
                $latestVersion = $form->versions()->create([
                    'version' => ((int) $form->versions()->max('version')) + 1,
                    'status' => 'draft',
                    'change_summary' => 'Dibuat atau diperbarui melalui Pembuat Form',
                ]);
            }

            $version = $latestVersion;
            $existingSections = $createNewVersion
                ? collect()
                : $version->sections()->with(['questions.options'])->get();
            $seenSectionIds = [];
            $seenQuestionIds = [];

            foreach (array_values($sections) as $sectionIndex => $sectionData) {
                $section = null;
                $requestedSectionId = $createNewVersion ? null : ($sectionData['id'] ?? null);

                if ($requestedSectionId) {
                    $section = $existingSections->firstWhere('id', (int) $requestedSectionId);
                }

                $sectionAttributes = [
                    'title' => trim((string) ($sectionData['title'] ?? 'Bagian pertanyaan')) ?: 'Bagian pertanyaan',
                    'description' => self::nullableString(self::cleanRichText((string) ($sectionData['description'] ?? ''))),
                    'sort_order' => $sectionIndex + 1,
                ];

                if ($section) {
                    $section->update($sectionAttributes);
                } else {
                    $section = $version->sections()->create($sectionAttributes + [
                        'code' => self::internalCode('SEC'),
                    ]);
                }

                $seenSectionIds[] = $section->id;
                $existingQuestions = $section->questions()->with('options')->get();
                $seenQuestionIdsForSection = [];

                foreach (array_values($sectionData['questions'] ?? []) as $questionIndex => $questionData) {
                    $question = null;
                    $requestedQuestionId = $createNewVersion ? null : ($questionData['id'] ?? null);

                    if ($requestedQuestionId) {
                        $question = $existingQuestions->firstWhere('id', (int) $requestedQuestionId);
                    }

                    $questionType = (string) ($questionData['type'] ?? 'text');
                    $questionAttributes = [
                        'label' => self::cleanRichText((string) ($questionData['label'] ?? '')),
                        'type' => $questionType,
                        'help_text' => self::nullableString(self::cleanRichText((string) ($questionData['help_text'] ?? ''))),
                        'config' => self::cleanConfig($questionData['config'] ?? []),
                        'is_required' => (bool) ($questionData['is_required'] ?? false),
                        'is_active' => true,
                        'sort_order' => $questionIndex + 1,
                    ];

                    if ($question) {
                        $question->update($questionAttributes);
                    } else {
                        $question = $section->questions()->create($questionAttributes + [
                            'code' => self::internalCode('Q'),
                        ]);
                    }

                    $seenQuestionIds[] = $question->id;
                    $seenQuestionIdsForSection[] = $question->id;
                    self::syncOptions($question, $questionData['options'] ?? [], $createNewVersion);
                }

                // Removed questions are archived when they already have answers, otherwise deleted.
                foreach ($existingQuestions as $oldQuestion) {
                    if (in_array($oldQuestion->id, $seenQuestionIdsForSection, true)) {
                        continue;
                    }

                    if ($oldQuestion->answers()->exists()) {
                        $oldQuestion->update(['is_active' => false]);
                        $oldQuestion->options()->whereDoesntHave('answers')->delete();
                        $oldQuestion->options()->whereHas('answers')->update(['is_active' => false]);
                    } else {
                        $oldQuestion->options()->delete();
                        $oldQuestion->delete();
                    }
                }
            }

            foreach ($existingSections as $oldSection) {
                if (in_array($oldSection->id, $seenSectionIds, true)) {
                    continue;
                }

                $hasAnswers = $oldSection->questions()->whereHas('answers')->exists();
                if ($hasAnswers) {
                    $oldSection->questions()->whereHas('answers')->update(['is_active' => false]);
                    $oldSection->questions()->whereDoesntHave('answers')->delete();
                } else {
                    $oldSection->delete();
                }
            }
        });
    }

    private static function syncOptions(SurveyQuestion $question, array $options, bool $newVersion): void
    {
        $choiceTypes = ['radio', 'checkbox', 'select'];
        $existingOptions = $newVersion ? collect() : $question->options()->get();
        $seenOptionIds = [];

        if (! in_array($question->type, $choiceTypes, true)) {
            foreach ($existingOptions as $oldOption) {
                if ($oldOption->answers()->exists()) {
                    $oldOption->update(['is_active' => false]);
                } else {
                    $oldOption->delete();
                }
            }
            return;
        }

        foreach (array_values($options) as $index => $optionData) {
            $label = trim((string) ($optionData['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $option = null;
            $requestedOptionId = $newVersion ? null : ($optionData['id'] ?? null);
            if ($requestedOptionId) {
                $option = $existingOptions->firstWhere('id', (int) $requestedOptionId);
            }

            $attributes = [
                'label' => $label,
                'value' => 'option_' . ($index + 1),
                'sort_order' => $index + 1,
                'is_active' => true,
            ];

            if ($option) {
                $option->update($attributes);
            } else {
                $option = $question->options()->create($attributes);
            }

            $seenOptionIds[] = $option->id;
        }

        foreach ($existingOptions as $oldOption) {
            if (in_array($oldOption->id, $seenOptionIds, true)) {
                continue;
            }

            if ($oldOption->answers()->exists()) {
                $oldOption->update(['is_active' => false]);
            } else {
                $oldOption->delete();
            }
        }
    }

    private static function internalCode(string $prefix): string
    {
        return $prefix . '-' . Str::upper(Str::random(12));
    }

    private static function cleanConfig(mixed $config): array
    {
        if (! is_array($config)) {
            return [];
        }

        $clean = [];
        foreach ($config as $key => $value) {
            // UI-only icon toggles are not part of the saved question configuration.
            if (is_string($key) && str_starts_with($key, '_ui_')) {
                continue;
            }
            if (is_string($value)) {
                $value = trim($value);
                $clean[$key] = $value === '' ? null : $value;
            } elseif (is_array($value)) {
                $clean[$key] = array_values(array_filter(array_map(static function ($item) {
                    if (is_array($item)) {
                        return array_filter(array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $item), static fn ($v) => $v !== null && $v !== '');
                    }
                    return is_string($item) ? trim($item) : $item;
                }, $value), static fn ($item) => $item !== null && $item !== []));
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    public static function cleanRichText(string $html): string
    {
        $html = preg_replace('/<\s*div\b[^>]*>/i', '<p>', $html) ?? $html;
        $html = preg_replace('/<\s*\/\s*div\s*>/i', '</p>', $html) ?? $html;
        $html = strip_tags($html, '<b><strong><i><em><u><br><p><ul><ol><li>');
        $html = preg_replace('/<(b|strong|i|em|u|br|p|ul|ol|li)\b[^>]*>/i', '<$1>', $html) ?? '';
        $html = preg_replace('/<\s*\/\s*(b|strong|i|em|u|p|ul|ol|li)\s*>/i', '</$1>', $html) ?? '';
        return trim($html);
    }

    private static function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        return $value === '' ? null : $value;
    }
}
