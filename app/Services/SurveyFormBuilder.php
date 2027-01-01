<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Assessment\TukType;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAccessLink;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Models\SurveyFormActivityLog;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Support\LevelOneClusterCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Persists the Google-Forms-style editor state into the existing version/section/question schema,
 * and provides version diffing, publishing workflow, and audit history monitoring.
 */
class SurveyFormBuilder
{
    public const QUESTION_TYPE_LABELS = [
        'text' => 'Jawaban singkat',
        'textarea' => 'Paragraf',
        'radio' => 'Pilihan ganda',
        'checkbox' => 'Kotak centang',
        'select' => 'Dropdown',
        'linear_scale' => 'Skala linear',
        'rating' => 'Rating',
        'multiple_grid' => 'Pilihan ganda grid',
        'checkbox_grid' => 'Kotak centang grid',
        'date' => 'Tanggal',
        'time' => 'Waktu',
        'number' => 'Angka',
        'file' => 'Upload file',
    ];

    public static function loadSections(SurveyForm $form, ?SurveyFormVersion $version = null): array
    {
        $version ??= $form->versions()->orderByDesc('version')->first();

        if (! $version) {
            return [];
        }

        return $version->sections()
            ->with(['questions.options'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (SurveySection $section): array => [
                'id' => $section->id,
                'code' => $section->code,
                'title' => $section->title,
                'description' => self::cleanRichText((string) ($section->description ?? '')),
                'questions' => $section->questions
                    ->where('is_active', true)
                    ->sortBy('sort_order')
                    ->values()
                    ->map(fn (SurveyQuestion $question): array => [
                        'id' => $question->id,
                        'code' => $question->code,
                        'label' => self::cleanRichText((string) $question->label),
                        'type' => $question->type,
                        'help_text' => self::cleanRichText((string) ($question->help_text ?? '')),
                        'config' => self::withEditableGrid($question->config ?? []),
                        'cluster_id' => $question->survey_cluster_id ? (int) $question->survey_cluster_id : null,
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

    /**
     * Data untuk memilih level dan jenis TUK: jumlah kegiatan tiap kombinasi dan template umum lain yang aktif.
     *
     * @return array{levels: list<array{id: int, name: string, code: string}>, sessions: list<array{level_id: int, tuk: list<string>, total: int}>, templates: list<array{id: int, name: string, audience: string, level_id: int|null, tuk_types: list<string>}>}
     */
    public static function usageOptions(?SurveyForm $form = null): array
    {
        $levels = QuestionnaireLevel::query()
            ->where(fn (Builder $query): Builder => $query->where('is_active', true)
                ->when($form?->questionnaire_level_id, fn (Builder $current): Builder => $current->orWhere('id', $form->questionnaire_level_id)))
            ->orderBy('sort_order')->orderBy('id')->get();
        $levelIds = $levels->pluck('id', 'code');
        $levelOneId = $levelIds[LevelOneClusterCatalog::LEVEL_CODE] ?? null;
        $allTukTypes = array_column(TukType::cases(), 'value');

        return [
            'levels' => $levels->map(fn (QuestionnaireLevel $level): array => [
                'id' => (int) $level->id, 'name' => $level->shortName(), 'code' => $level->code,
            ])->values()->all(),
            'sessions' => AssessmentSession::query()
                ->selectRaw('questionnaire_level_id, delivery_mode, COUNT(*) as total')
                ->groupBy('questionnaire_level_id', 'delivery_mode')
                ->toBase()->get()
                ->map(fn (object $row): array => [
                    'level_id' => (int) ($row->questionnaire_level_id ?? $levelOneId),
                    'tuk' => TukType::equivalentsOf($row->delivery_mode),
                    'total' => (int) $row->total,
                ])->all(),
            'templates' => SurveyForm::query()->with(['questionnaireLevel', 'clusterScheme.level'])
                ->whereNull('assessment_session_id')->where('is_active', true)
                ->when($form, fn (Builder $others): Builder => $others->whereKeyNot($form->getKey()))
                ->whereHas('versions', fn (Builder $versions): Builder => $versions->where('status', 'published'))
                ->orderBy('name')->get()
                ->map(fn (SurveyForm $other): array => [
                    'id' => (int) $other->id, 'name' => $other->name, 'audience' => $other->audience,
                    'level_id' => $levelIds[$other->levelCode()] ?? null,
                    'tuk_types' => $other->tuk_types ?? $allTukTypes,
                ])->all(),
        ];
    }

    /**
     * Skema kluster yang dapat dipilih di editor template (aktif, ditambah skema template saat ini).
     *
     * @return list<array{id: int, name: string, audience: string, level: string|null, level_id: int|null, clusters: list<array{id: int, name: string}>}>
     */
    public static function clusterSchemeOptions(?SurveyForm $form = null): array
    {
        return SurveyClusterScheme::query()
            ->with(['clusters', 'level'])
            ->where(fn ($query) => $query
                ->where('is_active', true)
                ->when($form?->survey_cluster_scheme_id, fn ($inner) => $inner->orWhere('id', $form->survey_cluster_scheme_id)))
            ->orderBy('audience')
            ->orderBy('name')
            ->get()
            ->map(fn (SurveyClusterScheme $scheme): array => [
                'id' => (int) $scheme->id,
                'name' => $scheme->name,
                'audience' => $scheme->audience,
                'level' => $scheme->level?->shortName(),
                'level_id' => $scheme->questionnaire_level_id,
                'clusters' => $scheme->clusters->map(fn (SurveyCluster $cluster): array => [
                    'id' => (int) $cluster->id,
                    'name' => $cluster->name,
                ])->values()->all(),
            ])
            ->all();
    }

    /**
     * Menambahkan saran kluster ("suggested_cluster") pada pertanyaan yang belum berkluster,
     * untuk ditampilkan di editor template sebagai tombol "Pakai saran".
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    public static function withClusterSuggestions(SurveyForm $form, array $sections): array
    {
        $scheme = $form->clusterScheme()->with('clusters')->first();
        if (! $scheme) {
            return $sections;
        }

        $assigner = app(SurveyClusterAssigner::class);
        $clusterNames = $scheme->clusters->pluck('name', 'id');

        foreach ($sections as $sectionIndex => $section) {
            foreach ($section['questions'] ?? [] as $questionIndex => $question) {
                if (! empty($question['cluster_id'])) {
                    continue;
                }

                $suggestion = $assigner->suggest($scheme, (string) $question['label'], (string) $question['type'], (array) ($question['config'] ?? []));
                if ($suggestion !== null) {
                    $sections[$sectionIndex]['questions'][$questionIndex]['suggested_cluster'] = [
                        'cluster_id' => $suggestion['cluster_id'],
                        'cluster_name' => (string) ($clusterNames[$suggestion['cluster_id']] ?? ''),
                        'config' => $suggestion['config'],
                    ];
                }
            }
        }

        return $sections;
    }

    /**
     * Jumlah pertanyaan aktif pada versi yang belum masuk kluster (null bila template tanpa skema).
     */
    public static function unclusteredQuestionCount(SurveyForm $form, ?SurveyFormVersion $version): ?int
    {
        if (! $form->survey_cluster_scheme_id || ! $version) {
            return null;
        }

        return SurveyQuestion::query()
            ->whereHas('section', fn ($query) => $query->where('survey_form_version_id', $version->id))
            ->where('is_active', true)
            ->whereNull('survey_cluster_id')
            ->count();
    }

    public static function saveSections(
        SurveyForm $form,
        array $sections,
        bool $forceNewDraft = false,
        bool $recordActivity = true,
    ): SurveyFormVersion {
        $clusterAssigner = app(SurveyClusterAssigner::class);

        return SurveyFormActivityLog::withoutRecording(function () use ($form, $sections, $forceNewDraft, $recordActivity, $clusterAssigner): SurveyFormVersion {
            return DB::transaction(function () use ($form, $sections, $forceNewDraft, $recordActivity, $clusterAssigner): SurveyFormVersion {
                $latestVersion = $form->versions()->orderByDesc('version')->first();
                $previousVersion = $latestVersion?->load(['sections.questions.options']);
                $createNewVersion = ! $latestVersion || $latestVersion->status !== 'draft';

                // Jika versi terakhir sudah dipublikasikan dan tidak ada perubahan apapun pada struktur maupun atribut form,
                // jangan membuat versi draf kosong agar tombol Publikasikan tidak muncul sia-sia.
                if ($latestVersion && $latestVersion->status !== 'draft' && ! $forceNewDraft && ! self::hasStructuralChanges($latestVersion, $sections)) {
                    return $latestVersion;
                }

                $previousSectionsById = collect();
                $previousQuestionsById = collect();

                if ($createNewVersion && $latestVersion) {
                    $previousSections = $latestVersion->sections()->with('questions')->get();
                    $previousSectionsById = $previousSections->keyBy('id');
                    $previousQuestionsById = $previousSections->flatMap->questions->keyBy('id');
                }

                if ($createNewVersion) {
                    $nextVersionNumber = ((int) $form->versions()->max('version')) + 1;
                    $latestVersion = $form->versions()->create([
                        'version' => $nextVersionNumber,
                        'status' => 'draft',
                        'change_summary' => $nextVersionNumber === 1
                            ? 'Draf awal template kuesioner (belum dipublikasikan)'
                            : 'Draf perubahan menunggu review & publikasi',
                    ]);
                }

                $version = $latestVersion;
                $clusterScheme = $form->clusterScheme()->with('clusters')->first();
                $suggestionScheme = $clusterScheme ?? $clusterAssigner->defaultSchemeFor($form);
                $hasSuggestedCluster = false;
                $existingSections = $createNewVersion
                    ? collect()
                    : $version->sections()->with(['questions.options'])->get();
                $seenSectionIds = [];
                $usedSectionCodes = [];

                foreach (array_values($sections) as $sectionIndex => $sectionData) {
                    $section = null;
                    $requestedSectionId = isset($sectionData['id']) ? (int) $sectionData['id'] : null;

                    if (! $createNewVersion && $requestedSectionId) {
                        $section = $existingSections->firstWhere('id', $requestedSectionId);
                    }

                    $sectionAttributes = [
                        'title' => trim((string) ($sectionData['title'] ?? 'Bagian pertanyaan')) ?: 'Bagian pertanyaan',
                        'description' => self::nullableString(self::cleanRichText((string) ($sectionData['description'] ?? ''))),
                        'sort_order' => $sectionIndex + 1,
                    ];

                    if ($section) {
                        $section->update($sectionAttributes);
                        $usedSectionCodes[] = $section->code;
                    } else {
                        $inheritedSectionCode = null;
                        if ($createNewVersion && $requestedSectionId && $previousSectionsById->has($requestedSectionId)) {
                            $candidateCode = (string) $previousSectionsById->get($requestedSectionId)->code;
                            if ($candidateCode !== '' && ! in_array($candidateCode, $usedSectionCodes, true)) {
                                $inheritedSectionCode = $candidateCode;
                            }
                        } elseif (! empty($sectionData['code']) && ! in_array((string) $sectionData['code'], $usedSectionCodes, true)) {
                            $inheritedSectionCode = (string) $sectionData['code'];
                        }

                        $sectionCode = $inheritedSectionCode ?: self::internalCode('SEC');
                        $usedSectionCodes[] = $sectionCode;

                        $section = $version->sections()->create($sectionAttributes + [
                            'code' => $sectionCode,
                        ]);
                    }

                    $seenSectionIds[] = $section->id;
                    $existingQuestions = $section->questions()->with('options')->get();
                    $seenQuestionIdsForSection = [];
                    $usedQuestionCodesForSection = [];

                    foreach (array_values($sectionData['questions'] ?? []) as $questionIndex => $questionData) {
                        $question = null;
                        $requestedQuestionId = isset($questionData['id']) ? (int) $questionData['id'] : null;

                        if (! $createNewVersion && $requestedQuestionId) {
                            $question = $existingQuestions->firstWhere('id', $requestedQuestionId);
                        }

                        $questionType = (string) ($questionData['type'] ?? 'text');
                        [$clusterId, $questionConfig] = self::resolveQuestionCluster(
                            $questionData,
                            $questionType,
                            self::cleanConfig($questionData['config'] ?? []),
                            $clusterScheme,
                            $suggestionScheme,
                            $clusterAssigner,
                        );
                        if ($clusterId !== null && ! $clusterScheme && ! array_key_exists('cluster_id', $questionData)) {
                            $hasSuggestedCluster = true;
                        }
                        $questionAttributes = [
                            'label' => self::cleanRichText((string) ($questionData['label'] ?? '')),
                            'type' => $questionType,
                            'help_text' => self::nullableString(self::cleanRichText((string) ($questionData['help_text'] ?? ''))),
                            'config' => self::cleanConfig($questionConfig),
                            'survey_cluster_id' => $clusterId,
                            'is_required' => (bool) ($questionData['is_required'] ?? false),
                            'is_active' => true,
                            'sort_order' => $questionIndex + 1,
                        ];

                        if ($question) {
                            $question->update($questionAttributes);
                            $usedQuestionCodesForSection[] = $question->code;
                        } else {
                            $inheritedQuestionCode = null;
                            if ($createNewVersion && $requestedQuestionId && $previousQuestionsById->has($requestedQuestionId)) {
                                $candidateQCode = (string) $previousQuestionsById->get($requestedQuestionId)->code;
                                if ($candidateQCode !== '' && ! in_array($candidateQCode, $usedQuestionCodesForSection, true)) {
                                    $inheritedQuestionCode = $candidateQCode;
                                }
                            } elseif (! empty($questionData['code']) && ! in_array((string) $questionData['code'], $usedQuestionCodesForSection, true)) {
                                $inheritedQuestionCode = (string) $questionData['code'];
                            }

                            $questionCode = $inheritedQuestionCode ?: self::internalCode('Q');
                            $usedQuestionCodesForSection[] = $questionCode;

                            $question = $section->questions()->create($questionAttributes + [
                                'code' => $questionCode,
                            ]);
                        }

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

                if ($hasSuggestedCluster && $suggestionScheme && ! $form->survey_cluster_scheme_id) {
                    $form->forceFill(['survey_cluster_scheme_id' => $suggestionScheme->id])->saveQuietly();
                }

                $savedVersion = $version->fresh(['sections.questions.options']);

                if ($recordActivity) {
                    $diff = self::compareVersions($previousVersion, $savedVersion);

                    SurveyFormActivityLog::record(
                        form: $form,
                        event: 'draft_saved',
                        subjectType: 'SurveyFormVersion',
                        subjectId: (int) $savedVersion->getKey(),
                        summary: "Draf versi #{$savedVersion->version} disimpan. {$diff['summary_line']}",
                        version: (int) $savedVersion->version,
                        changes: ['version_diff' => $diff],
                    );
                }

                return $savedVersion;
            });
        });
    }

    /**
     * Mempublikasikan versi draf terbaru, mengarsipkan versi terpublikasi sebelumnya,
     * mencatat alasan edit (change_summary), dan menyinkronkan tautan akses aktif.
     */
    /**
     * Isi editor yang belum disimpan sebagai versi sementara di memori, agar pratinjaunya memakai halaman
     * pengisian yang sebenarnya. ID pertanyaan adalah urutannya di seluruh template, mulai dari 1.
     *
     * @param  array<int, array<string, mixed>>  $sections
     */
    public static function unsavedVersion(SurveyForm $form, array $sections): SurveyFormVersion
    {
        $questionId = 0;
        $optionId = 0;
        $version = (new SurveyFormVersion(['version' => 1, 'status' => 'draft']))->setRelation('form', $form);

        return $version->setRelation('sections', SurveySection::make()->newCollection(array_map(
            function (array $section) use (&$questionId, &$optionId): SurveySection {
                $questions = array_map(function (array $data) use (&$questionId, &$optionId): SurveyQuestion {
                    $questionId++;
                    $options = array_values(array_filter((array) ($data['options'] ?? []), fn (mixed $option): bool => trim((string) ($option['label'] ?? '')) !== ''));
                    $question = (new SurveyQuestion)->forceFill([
                        'id' => $questionId,
                        'code' => (string) ($data['code'] ?? '') ?: 'BARU-'.$questionId,
                        'label' => self::cleanRichText((string) ($data['label'] ?? '')),
                        'type' => (string) ($data['type'] ?? 'text'),
                        'help_text' => self::cleanRichText((string) ($data['help_text'] ?? '')),
                        'config' => self::cleanConfig($data['config'] ?? []),
                        'is_required' => (bool) ($data['is_required'] ?? false),
                        'is_active' => true,
                        'sort_order' => $questionId,
                    ]);

                    return $question->setRelation('options', SurveyOption::make()->newCollection(array_map(
                        function (array $option) use (&$optionId): SurveyOption {
                            $optionId++;

                            return (new SurveyOption)->forceFill([
                                'id' => $optionId, 'label' => trim((string) $option['label']), 'value' => 'option_'.$optionId, 'is_active' => true, 'sort_order' => $optionId,
                            ]);
                        },
                        $options,
                    )));
                }, array_values((array) ($section['questions'] ?? [])));

                return (new SurveySection([
                    'title' => trim((string) ($section['title'] ?? '')) ?: 'Bagian pertanyaan',
                    'description' => self::cleanRichText((string) ($section['description'] ?? '')),
                ]))->setRelation('questions', SurveyQuestion::make()->newCollection($questions));
            },
            array_values($sections),
        )));
    }

    public static function publishVersion(SurveyForm $form, string $changeSummary, ?int $publishedBy = null): SurveyFormVersion
    {
        return SurveyFormActivityLog::withoutRecording(function () use ($form, $changeSummary, $publishedBy): SurveyFormVersion {
            return DB::transaction(function () use ($form, $changeSummary, $publishedBy): SurveyFormVersion {
                $latestVersion = $form->versions()->orderByDesc('version')->firstOrFail();
                $previousPublishedVersion = $form->versions()
                    ->where('status', 'published')
                    ->orderByDesc('version')
                    ->first();

                // Arsipkan versi-versi sebelumnya yang masih berstatus published
                $form->versions()
                    ->where('id', '!=', $latestVersion->id)
                    ->where('status', 'published')
                    ->update(['status' => 'archived']);

                $summary = trim($changeSummary);
                if ($summary === '') {
                    $summary = $latestVersion->version === 1
                        ? 'Publikasi perdana template kuesioner.'
                        : 'Pembaruan versi template kuesioner.';
                }

                $latestVersion->update([
                    'status' => 'published',
                    'published_at' => now(),
                    'published_by' => $publishedBy ?? auth()->id(),
                    'change_summary' => $summary,
                ]);

                // Arahkan tautan akses aktif untuk template kuesioner ini ke versi yang baru dipublikasikan
                $allVersionIds = $form->versions()->pluck('id')->all();
                if ($allVersionIds !== []) {
                    SurveyAccessLink::query()
                        ->whereIn('survey_form_version_id', $allVersionIds)
                        ->where('is_active', true)
                        ->update(['survey_form_version_id' => $latestVersion->id]);
                }

                $publishedVersion = $latestVersion->fresh(['publisher', 'sections.questions.options']);
                $diff = self::compareVersions($previousPublishedVersion, $publishedVersion);

                SurveyFormActivityLog::record(
                    form: $form,
                    event: 'version_published',
                    subjectType: 'SurveyFormVersion',
                    subjectId: (int) $publishedVersion->getKey(),
                    summary: "Versi #{$publishedVersion->version} dipublikasikan. {$summary}",
                    version: (int) $publishedVersion->version,
                    changes: [
                        'change_summary' => $summary,
                        'previous_published_version' => $previousPublishedVersion?->version,
                        'version_diff' => $diff,
                    ],
                );

                return $publishedVersion;
            });
        });
    }

    /**
     * Membandingkan dua versi template kuesioner untuk menghasilkan rincian penambahan,
     * pengurangan, dan perubahan bagian maupun pertanyaan.
     *
     * @return array{
     *   is_initial: bool,
     *   previous_version: ?int,
     *   current_version: int,
     *   added_sections: list<array{title: string, question_count: int}>,
     *   removed_sections: list<array{title: string, question_count: int}>,
     *   modified_sections: list<array{before: string, after: string, changes: list<string>}>,
     *   added_questions: list<array{label: string, type: string, section: string, is_required: bool}>,
     *   removed_questions: list<array{label: string, type: string, section: string}>,
     *   modified_questions: list<array{label: string, previous_label: ?string, type: string, section: string, changes: list<string>}>,
     *   counts: array<string, int>,
     *   summary_line: string
     * }
     */
    public static function compareVersions(?SurveyFormVersion $previous, SurveyFormVersion $current): array
    {
        $current->loadMissing(['sections.questions.options', 'sections.questions.cluster']);
        $currentSections = $current->sections->sortBy('sort_order')->values();
        $currentQuestionsFlat = self::flattenVersionQuestions($current);

        if (! $previous) {
            $addedSections = $currentSections->map(fn (SurveySection $sec): array => [
                'title' => $sec->title,
                'question_count' => $sec->questions->where('is_active', true)->count(),
            ])->values()->all();

            $addedQuestions = array_map(static fn (array $q): array => [
                'label' => $q['plain_label'],
                'type' => self::typeLabel($q['type']),
                'section' => $q['section_title'],
                'is_required' => $q['is_required'],
            ], $currentQuestionsFlat);

            $totalSections = count($addedSections);
            $totalQuestions = count($addedQuestions);

            return [
                'is_initial' => true,
                'previous_version' => null,
                'current_version' => (int) $current->version,
                'added_sections' => $addedSections,
                'removed_sections' => [],
                'modified_sections' => [],
                'added_questions' => $addedQuestions,
                'removed_questions' => [],
                'modified_questions' => [],
                'counts' => [
                    'added_sections' => $totalSections,
                    'removed_sections' => 0,
                    'modified_sections' => 0,
                    'added_questions' => $totalQuestions,
                    'removed_questions' => 0,
                    'modified_questions' => 0,
                    'total_sections' => $totalSections,
                    'total_questions' => $totalQuestions,
                ],
                'summary_line' => "Versi awal (#{$current->version}) dengan {$totalSections} bagian dan {$totalQuestions} pertanyaan.",
            ];
        }

        $previous->loadMissing(['sections.questions.options', 'sections.questions.cluster']);
        $previousSections = $previous->sections->sortBy('sort_order')->values();
        $previousQuestionsFlat = self::flattenVersionQuestions($previous);

        // 1. Bandingkan Bagian (Sections)
        $addedSections = [];
        $removedSections = [];
        $modifiedSections = [];
        $matchedPrevSectionIds = [];
        $renamedSections = [];

        foreach ($currentSections as $currSec) {
            $prevSec = $previousSections->first(fn (SurveySection $s): bool => ! in_array($s->id, $matchedPrevSectionIds, true) && $s->code === $currSec->code)
                ?? $previousSections->first(fn (SurveySection $s): bool => ! in_array($s->id, $matchedPrevSectionIds, true) && Str::lower(trim($s->title)) === Str::lower(trim($currSec->title)));

            if (! $prevSec) {
                $addedSections[] = [
                    'title' => $currSec->title,
                    'question_count' => $currSec->questions->where('is_active', true)->count(),
                ];

                continue;
            }

            $matchedPrevSectionIds[] = $prevSec->id;
            $secChanges = [];
            if (trim($prevSec->title) !== trim($currSec->title)) {
                $renamedSections[$prevSec->title] = $currSec->title;
                $secChanges[] = "Judul bagian diubah dari \"{$prevSec->title}\" menjadi \"{$currSec->title}\"";
            }
            if (self::plainText((string) $prevSec->description) !== self::plainText((string) $currSec->description)) {
                $secChanges[] = 'Petunjuk bagian diperbarui';
            }
            if ($secChanges !== []) {
                $modifiedSections[] = [
                    'before' => $prevSec->title,
                    'after' => $currSec->title,
                    'changes' => $secChanges,
                ];
            }
        }

        foreach ($previousSections as $prevSec) {
            if (! in_array($prevSec->id, $matchedPrevSectionIds, true)) {
                $removedSections[] = [
                    'title' => $prevSec->title,
                    'question_count' => $prevSec->questions->where('is_active', true)->count(),
                ];
            }
        }

        // 2. Bandingkan Pertanyaan (Questions)
        $addedQuestions = [];
        $removedQuestions = [];
        $modifiedQuestions = [];
        $matchedPrevQuestionIndices = [];

        // Tahap A: Cocokkan berdasarkan kode unik pertanyaan (code)
        $currToPrevMap = [];
        foreach ($currentQuestionsFlat as $cIdx => $currQ) {
            foreach ($previousQuestionsFlat as $pIdx => $prevQ) {
                if (in_array($pIdx, $matchedPrevQuestionIndices, true)) {
                    continue;
                }
                if ($currQ['code'] !== '' && $currQ['code'] === $prevQ['code']) {
                    $currToPrevMap[$cIdx] = $pIdx;
                    $matchedPrevQuestionIndices[] = $pIdx;
                    break;
                }
            }
        }

        // Tahap B: Fallback cocokkan berdasarkan teks pertanyaan (untuk versi lama yang kodenya berbeda)
        foreach ($currentQuestionsFlat as $cIdx => $currQ) {
            if (isset($currToPrevMap[$cIdx])) {
                continue;
            }
            foreach ($previousQuestionsFlat as $pIdx => $prevQ) {
                if (in_array($pIdx, $matchedPrevQuestionIndices, true)) {
                    continue;
                }
                if (Str::lower($currQ['plain_label']) === Str::lower($prevQ['plain_label'])) {
                    $currToPrevMap[$cIdx] = $pIdx;
                    $matchedPrevQuestionIndices[] = $pIdx;
                    break;
                }
            }
        }

        foreach ($currentQuestionsFlat as $cIdx => $currQ) {
            if (! isset($currToPrevMap[$cIdx])) {
                $addedQuestions[] = [
                    'label' => $currQ['plain_label'],
                    'type' => self::typeLabel($currQ['type']),
                    'section' => $currQ['section_title'],
                    'is_required' => $currQ['is_required'],
                ];

                continue;
            }

            $prevQ = $previousQuestionsFlat[$currToPrevMap[$cIdx]];
            // Pertanyaan di bagian yang hanya berganti judul tidak dihitung pindah bagian.
            $prevQ['section_title'] = $renamedSections[$prevQ['section_title']] ?? $prevQ['section_title'];
            $qChanges = self::diffQuestionAttributes($prevQ, $currQ);

            if ($qChanges !== []) {
                $modifiedQuestions[] = [
                    'label' => $currQ['plain_label'],
                    'previous_label' => $prevQ['plain_label'] !== $currQ['plain_label'] ? $prevQ['plain_label'] : null,
                    'type' => self::typeLabel($currQ['type']),
                    'section' => $currQ['section_title'],
                    'changes' => $qChanges,
                ];
            }
        }

        foreach ($previousQuestionsFlat as $pIdx => $prevQ) {
            if (! in_array($pIdx, $matchedPrevQuestionIndices, true)) {
                $removedQuestions[] = [
                    'label' => $prevQ['plain_label'],
                    'type' => self::typeLabel($prevQ['type']),
                    'section' => $prevQ['section_title'],
                ];
            }
        }

        $counts = [
            'added_sections' => count($addedSections),
            'removed_sections' => count($removedSections),
            'modified_sections' => count($modifiedSections),
            'added_questions' => count($addedQuestions),
            'removed_questions' => count($removedQuestions),
            'modified_questions' => count($modifiedQuestions),
            'total_sections' => $currentSections->count(),
            'total_questions' => count($currentQuestionsFlat),
        ];

        $parts = [];
        if ($counts['added_questions'] > 0) {
            $parts[] = "+{$counts['added_questions']} pertanyaan ditambahkan";
        }
        if ($counts['removed_questions'] > 0) {
            $parts[] = "-{$counts['removed_questions']} pertanyaan dihapus";
        }
        if ($counts['modified_questions'] > 0) {
            $parts[] = "~{$counts['modified_questions']} pertanyaan diubah";
        }
        if ($counts['added_sections'] > 0) {
            $parts[] = "+{$counts['added_sections']} bagian baru";
        }
        if ($counts['removed_sections'] > 0) {
            $parts[] = "-{$counts['removed_sections']} bagian dihapus";
        }
        if ($counts['modified_sections'] > 0) {
            $parts[] = "~{$counts['modified_sections']} bagian diubah";
        }

        $summaryLine = $parts !== []
            ? implode(', ', $parts)
            : 'Penyesuaian minor pengaturan atau urutan tampilan form.';

        return [
            'is_initial' => false,
            'previous_version' => (int) $previous->version,
            'current_version' => (int) $current->version,
            'added_sections' => $addedSections,
            'removed_sections' => $removedSections,
            'modified_sections' => $modifiedSections,
            'added_questions' => $addedQuestions,
            'removed_questions' => $removedQuestions,
            'modified_questions' => $modifiedQuestions,
            'counts' => $counts,
            'summary_line' => $summaryLine,
        ];
    }

    /**
     * Menghasilkan daftar riwayat seluruh versi template kuesioner beserta diff terhadap versi sebelumnya.
     *
     * @return list<array<string, mixed>>
     */
    public static function versionHistory(SurveyForm $form): array
    {
        $versions = $form->versions()
            ->with(['publisher', 'sections.questions.options'])
            ->withCount('submissions')
            ->orderBy('version')
            ->get();

        $history = [];
        $previous = null;

        foreach ($versions as $version) {
            $diff = self::compareVersions($previous, $version);
            $history[] = [
                'id' => $version->id,
                'version' => (int) $version->version,
                'status' => (string) $version->status,
                'status_label' => match ($version->status) {
                    'published' => 'Dipublikasikan (Tayang)',
                    'draft' => 'Draf (Belum Dipublikasikan)',
                    'archived' => 'Diarsipkan (Versi Lama)',
                    default => ucfirst((string) $version->status),
                },
                'change_summary' => $version->change_summary,
                'published_at' => $version->published_at?->translatedFormat('d M Y, H:i'),
                'updated_at' => $version->updated_at?->translatedFormat('d M Y, H:i'),
                'publisher_name' => $version->publisher?->name ?? ($version->status === 'published' ? 'Sistem / Administrator' : null),
                'submissions_count' => (int) ($version->submissions_count ?? 0),
                'diff' => $diff,
            ];
            $previous = $version;
        }

        return array_reverse($history);
    }

    public static function hasStructuralChanges(SurveyFormVersion $version, array $incomingSections): bool
    {
        $existingNormalized = self::normalizeSectionsForComparison(self::loadSections($version->form, $version));
        $incomingNormalized = self::normalizeSectionsForComparison($incomingSections);

        return $existingNormalized !== $incomingNormalized;
    }

    private static function normalizeSectionsForComparison(array $sections): array
    {
        return array_values(array_map(static function (array $section): array {
            return [
                'title' => trim((string) ($section['title'] ?? 'Bagian pertanyaan')) ?: 'Bagian pertanyaan',
                'description' => self::nullableString(self::cleanRichText((string) ($section['description'] ?? ''))),
                'questions' => array_values(array_map(static function (array $question): array {
                    $type = (string) ($question['type'] ?? 'text');
                    $choiceTypes = ['radio', 'checkbox', 'select'];
                    $options = in_array($type, $choiceTypes, true)
                        ? array_values(array_filter(array_map(
                            static fn ($opt): string => trim((string) ($opt['label'] ?? '')),
                            is_array($question['options'] ?? null) ? $question['options'] : []
                        ), static fn (string $label): bool => $label !== ''))
                        : [];

                    return [
                        'label' => self::cleanRichText((string) ($question['label'] ?? '')),
                        'type' => $type,
                        'help_text' => self::nullableString(self::cleanRichText((string) ($question['help_text'] ?? ''))),
                        'is_required' => (bool) ($question['is_required'] ?? false),
                        'config' => self::cleanConfig($question['config'] ?? []),
                        'cluster_id' => isset($question['cluster_id']) && $question['cluster_id'] !== '' ? (int) $question['cluster_id'] : null,
                        'options' => $options,
                    ];
                }, is_array($section['questions'] ?? null) ? $section['questions'] : [])),
            ];
        }, $sections));
    }

    /**
     * @return list<array{
     *   id: int,
     *   code: string,
     *   label: string,
     *   plain_label: string,
     *   type: string,
     *   help_text: string,
     *   is_required: bool,
     *   config: array<string, mixed>,
     *   options: list<string>,
     *   section_title: string
     * }>
     */
    private static function flattenVersionQuestions(SurveyFormVersion $version): array
    {
        $items = [];
        foreach ($version->sections->sortBy('sort_order') as $section) {
            foreach ($section->questions->where('is_active', true)->sortBy('sort_order') as $question) {
                $options = $question->options
                    ->where('is_active', true)
                    ->sortBy('sort_order')
                    ->map(fn ($o): string => trim((string) $o->label))
                    ->filter(fn (string $l): bool => $l !== '')
                    ->values()
                    ->all();

                $items[] = [
                    'id' => (int) $question->id,
                    'code' => (string) $question->code,
                    'label' => self::cleanRichText((string) $question->label),
                    'plain_label' => self::plainText((string) $question->label),
                    'type' => (string) $question->type,
                    'help_text' => self::plainText((string) ($question->help_text ?? '')),
                    'is_required' => (bool) $question->is_required,
                    'config' => SurveyClusterAssigner::withoutClusterConfig(self::cleanConfig($question->config ?? [])),
                    'cluster' => self::clusterDescription($question),
                    'options' => $options,
                    'section_title' => (string) $section->title,
                ];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $prevQ
     * @param  array<string, mixed>  $currQ
     * @return list<string>
     */
    private static function diffQuestionAttributes(array $prevQ, array $currQ): array
    {
        $changes = [];

        if ($prevQ['plain_label'] !== $currQ['plain_label']) {
            $changes[] = "Teks pertanyaan diubah dari \"{$prevQ['plain_label']}\" menjadi \"{$currQ['plain_label']}\"";
        } elseif ($prevQ['label'] !== $currQ['label']) {
            $changes[] = 'Format tampilan teks pertanyaan diperbarui';
        }

        if ($prevQ['type'] !== $currQ['type']) {
            $changes[] = 'Tipe jawaban diubah dari '.self::typeLabel($prevQ['type']).' menjadi '.self::typeLabel($currQ['type']);
        }

        if ($prevQ['is_required'] !== $currQ['is_required']) {
            $changes[] = $currQ['is_required'] ? 'Diubah menjadi Wajib diisi' : 'Diubah menjadi Opsional (tidak wajib)';
        }

        if ($prevQ['help_text'] !== $currQ['help_text']) {
            $changes[] = 'Instruksi / petunjuk pertanyaan diperbarui';
        }

        if ($prevQ['options'] !== $currQ['options']) {
            $addedOpts = array_values(array_diff($currQ['options'], $prevQ['options']));
            $removedOpts = array_values(array_diff($prevQ['options'], $currQ['options']));
            $optParts = [];
            if ($addedOpts !== []) {
                $optParts[] = '+opsi: '.implode(', ', $addedOpts);
            }
            if ($removedOpts !== []) {
                $optParts[] = '-opsi: '.implode(', ', $removedOpts);
            }
            $changes[] = 'Pilihan jawaban diperbarui'.($optParts !== [] ? ' ('.implode('; ', $optParts).')' : '');
        }

        if ($prevQ['config'] !== $currQ['config']) {
            $changes[] = 'Pengaturan / skala jawaban diperbarui';
        }

        if (($prevQ['cluster'] ?? '') !== ($currQ['cluster'] ?? '')) {
            $changes[] = 'Kluster laporan diubah dari "'.(($prevQ['cluster'] ?? '') ?: 'tanpa kluster').'" menjadi "'.(($currQ['cluster'] ?? '') ?: 'tanpa kluster').'"';
        }

        if ($prevQ['section_title'] !== $currQ['section_title']) {
            $changes[] = "Dipindahkan dari bagian \"{$prevQ['section_title']}\" ke \"{$currQ['section_title']}\"";
        }

        return $changes;
    }

    public static function typeLabel(string $type): string
    {
        return self::QUESTION_TYPE_LABELS[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    public static function plainText(string $html): string
    {
        $text = strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />', '</li>'], ' ', $html));
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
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
                'value' => 'option_'.($index + 1),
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

    /**
     * Kluster pertanyaan yang akan disimpan. Bila data pertanyaan memuat "cluster_id" (editor
     * template), pilihan itu dipakai apa adanya selama kluster ada di skema template. Bila tidak
     * (import/template bawaan), kluster disarankan otomatis dari skema template.
     *
     * @param  array<string, mixed>  $questionData
     * @param  array<string, mixed>  $config
     * @return array{0: int|null, 1: array<string, mixed>}
     */
    private static function resolveQuestionCluster(
        array $questionData,
        string $questionType,
        array $config,
        ?SurveyClusterScheme $clusterScheme,
        ?SurveyClusterScheme $suggestionScheme,
        SurveyClusterAssigner $clusterAssigner,
    ): array {
        if (array_key_exists('cluster_id', $questionData)) {
            $clusterId = filled($questionData['cluster_id']) ? (int) $questionData['cluster_id'] : null;
            $isInScheme = $clusterId !== null && $clusterScheme?->clusters->contains('id', $clusterId);

            return $isInScheme
                ? [$clusterId, SurveyClusterAssigner::withClusterConfig($config, self::sanitizeClusterConfig($config))]
                : [null, SurveyClusterAssigner::withoutClusterConfig($config)];
        }

        if (! $suggestionScheme) {
            return [null, SurveyClusterAssigner::withoutClusterConfig($config)];
        }

        $suggestion = $clusterAssigner->suggest($suggestionScheme, (string) ($questionData['label'] ?? ''), $questionType, $config);
        if ($suggestion === null) {
            return [null, SurveyClusterAssigner::withoutClusterConfig($config)];
        }

        // Rincian butir yang ditulis pada file import (mis. No. Butir) didahulukan dari saran.
        return [$suggestion['cluster_id'], SurveyClusterAssigner::withClusterConfig($config, array_merge($suggestion['config'], self::sanitizeClusterConfig($config)))];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private static function sanitizeClusterConfig(array $config): array
    {
        $clusterConfig = SurveyClusterAssigner::clusterConfig($config);

        if (! array_key_exists((string) ($clusterConfig[SurveyCluster::CONFIG_SCORING] ?? ''), SurveyCluster::SCORING_LABELS)) {
            unset($clusterConfig[SurveyCluster::CONFIG_SCORING]);
        }
        if (! array_key_exists((string) ($clusterConfig[SurveyCluster::CONFIG_EXPECTED] ?? ''), SurveyCluster::EXPECTED_LABELS)) {
            unset($clusterConfig[SurveyCluster::CONFIG_EXPECTED]);
        }
        if (isset($clusterConfig[SurveyCluster::CONFIG_ORDER]) && ! is_numeric($clusterConfig[SurveyCluster::CONFIG_ORDER])) {
            unset($clusterConfig[SurveyCluster::CONFIG_ORDER]);
        }
        foreach ([SurveyCluster::CONFIG_ITEM, SurveyCluster::CONFIG_LABEL] as $textKey) {
            if (isset($clusterConfig[$textKey])) {
                $clusterConfig[$textKey] = Str::limit(trim((string) $clusterConfig[$textKey]), 120, '');
            }
        }

        return $clusterConfig;
    }

    /**
     * Ringkasan kluster pertanyaan untuk riwayat versi, mis. "Materi Uji Kompetensi · F1 · Skala".
     */
    private static function clusterDescription(SurveyQuestion $question): string
    {
        if (! $question->survey_cluster_id) {
            return '';
        }

        $config = is_array($question->config) ? $question->config : [];
        $parts = [(string) ($question->cluster?->name ?? 'Kluster #'.$question->survey_cluster_id)];
        if (filled($config[SurveyCluster::CONFIG_ITEM] ?? null)) {
            $parts[] = (string) $config[SurveyCluster::CONFIG_ITEM];
        }
        if (filled($config[SurveyCluster::CONFIG_SCORING] ?? null)) {
            $parts[] = SurveyCluster::SCORING_LABELS[$config[SurveyCluster::CONFIG_SCORING]] ?? (string) $config[SurveyCluster::CONFIG_SCORING];
        }
        if (filled($config[SurveyCluster::CONFIG_EXPECTED] ?? null)) {
            $parts[] = 'harapan '.(SurveyCluster::EXPECTED_LABELS[$config[SurveyCluster::CONFIG_EXPECTED]] ?? (string) $config[SurveyCluster::CONFIG_EXPECTED]);
        }
        if (filled($config[SurveyCluster::CONFIG_LABEL] ?? null)) {
            $parts[] = 'kolom "'.$config[SurveyCluster::CONFIG_LABEL].'"';
        }

        return implode(' · ', $parts);
    }

    private static function internalCode(string $prefix): string
    {
        return $prefix.'-'.Str::upper(Str::random(12));
    }

    /**
     * Editor template menulis baris/kolom kisi sebagai teks (satu per baris), sedangkan portal, validasi,
     * dan laporan membaca daftar grid_rows/grid_columns. Teks dari editor diubah menjadi daftar itu.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private static function withStoredGrid(array $config): array
    {
        foreach (['grid_rows', 'grid_columns'] as $gridKey) {
            $labels = array_values(array_filter(
                array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($config[$gridKey.'_text'] ?? '')) ?: []),
                static fn (string $label): bool => $label !== '',
            ));
            unset($config[$gridKey.'_text']);
            if ($labels !== []) {
                $config[$gridKey] = array_map(static fn (string $label): array => ['label' => $label], $labels);
            }
        }

        return $config;
    }

    /**
     * Kebalikan withStoredGrid(): baris/kolom kisi sebagai teks agar terisi di editor template.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private static function withEditableGrid(array $config): array
    {
        foreach (['grid_rows', 'grid_columns'] as $gridKey) {
            if (is_array($config[$gridKey] ?? null)) {
                $config[$gridKey.'_text'] = implode("\n", array_map(
                    static fn (mixed $item): string => trim((string) (is_array($item) ? ($item['label'] ?? '') : $item)),
                    $config[$gridKey],
                ));
            }
        }

        return $config;
    }

    private static function cleanConfig(mixed $config): array
    {
        if (! is_array($config)) {
            return [];
        }

        $clean = [];
        foreach (self::withStoredGrid($config) as $key => $value) {
            if (is_string($key) && str_starts_with($key, '_ui_')) {
                continue;
            }
            if (is_string($value)) {
                $value = trim($value);
                if ($value !== '') {
                    $clean[$key] = $value;
                }
            } elseif (is_array($value)) {
                $filtered = array_values(array_filter(array_map(static function ($item) {
                    if (is_array($item)) {
                        return array_filter(array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $item), static fn ($v) => $v !== null && $v !== '');
                    }

                    return is_string($item) ? trim($item) : $item;
                }, $value), static fn ($item) => $item !== null && $item !== [] && $item !== ''));
                if ($filtered !== []) {
                    $clean[$key] = $filtered;
                }
            } elseif ($value !== null) {
                $clean[$key] = $value;
            }
        }

        ksort($clean);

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
