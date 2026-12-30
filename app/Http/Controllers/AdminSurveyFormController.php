<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Assessment\TukType;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Services\SurveyFormBuilder;
use App\Support\RespondentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminSurveyFormController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', SurveyForm::class);

        $payload = $this->validated($request);
        $sections = $this->decodeSections($payload['sections']);

        $form = DB::transaction(function () use ($payload, $sections): SurveyForm {
            $form = SurveyForm::create([
                'assessment_session_id' => filled($payload['assessment_session_id'] ?? null) ? (int) $payload['assessment_session_id'] : null,
                'survey_cluster_scheme_id' => $payload['survey_cluster_scheme_id'],
                'questionnaire_level_id' => $payload['questionnaire_level_id'],
                'tuk_types' => $payload['tuk_types'],
                'code' => 'FORM-'.Str::upper(Str::random(10)),
                'name' => trim($payload['name']),
                'description' => filled($payload['description'] ?? null) ? trim($payload['description']) : null,
                'audience' => $payload['audience'],
                'allow_guest' => false,
                'is_active' => true,
            ]);
            SurveyFormBuilder::saveSections($form, $sections, true);

            return $form;
        });

        return redirect()
            ->to(SurveyFormResource::getUrl('edit', ['record' => $form]))
            ->with('success', 'Draf Versi #1 berhasil dibuat. Klik tombol Publikasikan di kanan atas jika siap ditayangkan.');
    }

    public function update(Request $request, SurveyForm $surveyForm): RedirectResponse
    {
        Gate::authorize('update', $surveyForm);

        $payload = $this->validated($request);
        $sections = $this->decodeSections($payload['sections']);

        $savedVersion = DB::transaction(function () use ($payload, $sections, $surveyForm) {
            $newSessionId = filled($payload['assessment_session_id'] ?? null) ? (int) $payload['assessment_session_id'] : null;
            $newName = trim($payload['name']);
            $newDescription = filled($payload['description'] ?? null) ? trim($payload['description']) : null;
            $newAudience = $payload['audience'];
            $newSchemeId = $payload['survey_cluster_scheme_id'];

            $metadataChanged = (int) ($surveyForm->assessment_session_id ?? 0) !== (int) ($newSessionId ?? 0)
                || (int) ($surveyForm->survey_cluster_scheme_id ?? 0) !== (int) ($newSchemeId ?? 0)
                || $surveyForm->name !== $newName
                || ($surveyForm->description ?? null) !== $newDescription
                || $surveyForm->audience !== $newAudience;

            $surveyForm->update([
                'assessment_session_id' => $newSessionId,
                'name' => $newName,
                'description' => $newDescription,
                'audience' => $newAudience,
                'survey_cluster_scheme_id' => $newSchemeId,
                'questionnaire_level_id' => $payload['questionnaire_level_id'],
                'tuk_types' => $payload['tuk_types'],
            ]);

            return SurveyFormBuilder::saveSections($surveyForm->fresh(), $sections, $metadataChanged);
        });

        $message = $savedVersion->status === 'draft'
            ? "Perubahan disimpan pada Draf Versi #{$savedVersion->version}. Selama belum dipublikasikan, versi tayang tidak terpengaruh."
            : "Versi #{$savedVersion->version} sudah sesuai dan tetap berstatus Dipublikasikan.";

        return redirect()
            ->to(SurveyFormResource::getUrl('edit', ['record' => $surveyForm->fresh()]))
            ->with('success', $message);
    }

    /**
     * @return array{name: string, description: ?string, assessment_session_id: ?int, audience: string, survey_cluster_scheme_id: ?int, questionnaire_level_id: ?int, tuk_types: list<string>|null, sections: string}
     */
    private function validated(Request $request): array
    {
        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'assessment_session_id' => ['nullable', 'integer', 'exists:assessment_sessions,id'],
            'audience' => ['required', RespondentType::rule()],
            'survey_cluster_scheme_id' => ['nullable', 'integer', 'exists:survey_cluster_schemes,id'],
            'questionnaire_level_id' => ['nullable', 'integer', 'exists:questionnaire_levels,id'],
            'tuk_types' => ['nullable', 'array'],
            'tuk_types.*' => ['nullable', Rule::enum(TukType::class)],
            'sections' => ['required', 'string'],
        ], [
            'name.required' => 'Nama template wajib diisi.',
            'assessment_session_id.exists' => 'Program yang dipilih tidak ditemukan.',
            'survey_cluster_scheme_id.exists' => 'Kluster pertanyaan yang dipilih tidak ditemukan.',
            'sections.required' => 'Struktur pertanyaan wajib dikirim.',
        ]);

        $payload['survey_cluster_scheme_id'] = filled($payload['survey_cluster_scheme_id'] ?? null) ? (int) $payload['survey_cluster_scheme_id'] : null;

        $payload['questionnaire_level_id'] = filled($payload['questionnaire_level_id'] ?? null) ? (int) $payload['questionnaire_level_id'] : null;

        $scheme = SurveyClusterScheme::query()->find($payload['survey_cluster_scheme_id']);
        if ($scheme !== null && $scheme->audience !== $payload['audience']) {
            throw ValidationException::withMessages([
                'survey_cluster_scheme_id' => 'Kluster pertanyaan harus untuk jenis responden yang sama dengan template.',
            ]);
        }

        // Template khusus satu program mengikuti level dan jenis TUK program tersebut.
        if (filled($payload['assessment_session_id'] ?? null)) {
            return [...$payload, 'questionnaire_level_id' => null, 'tuk_types' => null];
        }

        if ($payload['questionnaire_level_id'] !== null && $scheme?->questionnaire_level_id !== null
            && $scheme->questionnaire_level_id !== $payload['questionnaire_level_id']) {
            throw ValidationException::withMessages([
                'survey_cluster_scheme_id' => 'Kluster pertanyaan harus untuk level yang sama dengan template.',
            ]);
        }

        $tukTypes = isset($payload['tuk_types']) ? array_values(array_filter($payload['tuk_types'])) : null;
        if ($tukTypes === []) {
            throw ValidationException::withMessages(['tuk_types' => 'Pilih minimal satu jenis TUK.']);
        }
        $payload['tuk_types'] = $tukTypes;

        return $payload;
    }

    private function decodeSections(string $json): array
    {
        $sections = json_decode($json, true);
        if (! is_array($sections)) {
            throw ValidationException::withMessages(['sections' => 'Struktur pertanyaan tidak valid.']);
        }

        $sections = $this->normalizeSections($sections);
        if (collect($sections)->sum(fn (array $section): int => count($section['questions'] ?? [])) === 0) {
            throw ValidationException::withMessages(['sections' => 'Tambahkan minimal satu pertanyaan sebelum menyimpan template.']);
        }

        return $sections;
    }

    private function normalizeSections(array $sections): array
    {
        $allowedTypes = ['text', 'textarea', 'radio', 'checkbox', 'select', 'file', 'linear_scale', 'rating', 'multiple_grid', 'checkbox_grid', 'date', 'time', 'number'];

        return array_values(array_filter(array_map(function (mixed $section) use ($allowedTypes): ?array {
            if (! is_array($section)) {
                return null;
            }
            $questions = array_values(array_filter(array_map(function (mixed $question) use ($allowedTypes): ?array {
                if (! is_array($question) || trim(strip_tags((string) ($question['label'] ?? ''))) === '') {
                    return null;
                }
                $type = (string) ($question['type'] ?? 'text');

                return [
                    'id' => isset($question['id']) ? (int) $question['id'] : null,
                    'code' => filled($question['code'] ?? null) ? trim((string) $question['code']) : null,
                    'label' => self::cleanRichText((string) $question['label']),
                    'type' => in_array($type, $allowedTypes, true) ? $type : 'text',
                    'help_text' => filled($question['help_text'] ?? null) ? self::cleanRichText((string) $question['help_text']) : null,
                    'config' => is_array($question['config'] ?? null) ? $question['config'] : [],
                    'cluster_id' => filled($question['cluster_id'] ?? null) ? (int) $question['cluster_id'] : null,
                    'is_required' => (bool) ($question['is_required'] ?? false),
                    'options' => array_values(array_filter(array_map(static fn (mixed $option): ?array => is_array($option) && trim((string) ($option['label'] ?? '')) !== '' ? ['id' => isset($option['id']) ? (int) $option['id'] : null, 'label' => trim((string) $option['label'])] : null, is_array($question['options'] ?? null) ? $question['options'] : []))),
                ];
            }, is_array($section['questions'] ?? null) ? $section['questions'] : [])));

            return [
                'id' => isset($section['id']) ? (int) $section['id'] : null,
                'code' => filled($section['code'] ?? null) ? trim((string) $section['code']) : null,
                'title' => trim((string) ($section['title'] ?? 'Bagian pertanyaan')) ?: 'Bagian pertanyaan',
                'description' => filled(strip_tags((string) ($section['description'] ?? ''))) ? self::cleanRichText((string) $section['description']) : null,
                'questions' => $questions,
            ];
        }, $sections), static fn (?array $section): bool => $section !== null));
    }

    /** Allow only basic formatting emitted by the custom rich-text toolbar. */
    private static function cleanRichText(string $html): string
    {
        $html = preg_replace('/<\s*div\b[^>]*>/i', '<p>', $html) ?? $html;
        $html = preg_replace('/<\s*\/\s*div\s*>/i', '</p>', $html) ?? $html;
        $html = strip_tags($html, '<b><strong><i><em><u><br><p><ul><ol><li>');
        $html = preg_replace('/<(b|strong|i|em|u|br|p|ul|ol|li)\b[^>]*>/i', '<$1>', $html) ?? '';
        $html = preg_replace('/<\s*\/\s*(b|strong|i|em|u|p|ul|ol|li)\s*>/i', '</$1>', $html) ?? '';

        return trim($html);
    }
}
