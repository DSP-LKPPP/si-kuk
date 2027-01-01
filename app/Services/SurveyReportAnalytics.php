<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Models\AssessmentSession;
use App\Models\SurveyAnswer;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
use App\Support\LevelOneClusterCatalog;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\YesNoAnswer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Menghitung data agregat dashboard laporan kuesioner (Highcharts) per jenis responden:
 * peserta, pengawas, dan penyelenggara (pelaksana). Hanya data agregat, tanpa jawaban individual.
 */
class SurveyReportAnalytics
{
    /** Tanggal pelaksanaan ujian; jika kosong memakai tanggal pengiriman (hasil import lama). */
    private const EVENT_DATE_SQL = 'COALESCE(assessment_date, DATE(submitted_at))';

    private const SCORE_TYPES = ['linear_scale', 'rating', 'number'];

    private const SCALE_TYPES = ['linear_scale', 'rating'];

    private const CHOICE_TYPES = ['radio', 'select', 'checkbox'];

    private const GRID_TYPES = ['multiple_grid', 'checkbox_grid'];

    private const CLUSTER_SCOPE_FILTERED = 'filtered';

    private const CLUSTER_SCOPE_DEFAULT = 'default';

    /** Jumlah pertanyaan pilihan/skala pada data laporan yang belum masuk kluster skema terpilih. */
    private int $unclusteredQuestionCount = 0;

    /**
     * @param  array{mode: string, level?: string|array, levels?: array, program?: string|array, programs?: array, from: ?Carbon, to: ?Carbon, period?: string}  $filters
     */
    public function __construct(private readonly string $audience, private readonly array $filters) {}

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $base = $this->submissionQuery();
        $ids = (clone $base)->select('survey_submissions.id');

        $responseCount = (clone $base)->count();
        $programIds = (clone $base)->whereNotNull('assessment_session_id')->distinct()->pluck('assessment_session_id')->all();
        $issueCount = (clone $base)->where('has_issue', true)->count();

        $questionStats = $responseCount > 0 ? $this->collectQuestionStats($ids) : [];
        [$sectionGrouping, $clusterSections, $clusterScope, $unscoredDetailRows, $clusterScheme] = $this->buildClusterSections($questionStats, $base);
        $sections = $clusterSections !== [] ? $clusterSections : $this->buildSections($questionStats);
        $scaleQuestions = $this->scaleQuestions($questionStats);

        $overallIndexes = array_column($scaleQuestions, 'index');
        $answerCount = (int) array_sum(array_column($questionStats, 'n'));

        return [
            'kpis' => [
                'responses' => $responseCount,
                'programs' => count($programIds),
                'answers' => $answerCount,
                'completion' => round((float) ((clone $base)->avg('completion_percentage') ?? 0), 1),
                'index' => $overallIndexes === [] ? null : round(array_sum($overallIndexes) / count($overallIndexes), 1),
                'issues' => $issueCount,
                'issue_rate' => $responseCount > 0 ? round($issueCount / $responseCount * 100, 1) : 0.0,
            ],
            'trend' => $this->trend($base),
            'breakdowns' => [
                'age_group' => $this->breakdown($base, 'age_group'),
                'occupation' => $this->breakdown($base, 'occupation'),
                'education' => $this->breakdown($base, 'education'),
                'institution' => $this->breakdown($base, 'institution'),
                'execution_label' => $this->breakdown($base, 'execution_label', 0),
                'main_proctor_name' => $this->breakdown($base, 'main_proctor_name'),
                'location' => $this->breakdown($base, 'location', 0),
            ],
            'execution_locations' => $this->executionLocations($base, 0),
            'issue_handlers' => $this->issueHandlers($ids),
            'recent_issues' => $this->recentIssues($ids),
            'attendance' => $this->attendance($programIds, $base),
            'sections' => $sections,
            'section_grouping' => $sectionGrouping,
            'section_cluster_scheme' => $clusterScheme?->code,
            'section_grouping_meta' => $this->sectionGroupingMeta($clusterScheme, $clusterScope),
            'level_one_detail' => $this->levelOneDetail($clusterScheme, $clusterSections, $unscoredDetailRows),
            'section_chart' => [
                'count_labels' => array_column($sections, 'title'),
                'count_values' => array_column($sections, 'answer_count'),
                'score_labels' => array_column(array_filter($sections, fn (array $s): bool => $s['average_score'] !== null), 'title'),
                'score_values' => array_column(array_filter($sections, fn (array $s): bool => $s['average_score'] !== null), 'average_score'),
                'index_labels' => array_column(array_filter($sections, fn (array $s): bool => $s['index'] !== null), 'title'),
                'index_values' => array_column(array_filter($sections, fn (array $s): bool => $s['index'] !== null), 'index'),
            ],
            'lowest_questions' => $this->rankedQuestions($scaleQuestions),
            'scale_stack' => $this->stackedScale($scaleQuestions),
            'choice_stack' => $this->stackedChoices($questionStats),
        ];
    }

    private function submissionQuery(): Builder
    {
        $query = SurveySubmission::query()
            ->where('respondent_type', $this->audience)
            ->whereIn('status', ['submitted', 'completed'])
            ->whereNull('voided_at');

        $mode = (string) ($this->filters['mode'] ?? 'all');
        if (TukType::tryFrom($mode) !== null) {
            $query->whereHas('assessmentSession', fn (Builder $session) => $session->where('delivery_mode', $mode));
        } elseif (in_array($mode, ['online', 'ujian_daerah'], true)) {
            $this->applyModeFilter($query, $mode);
        }

        $levelCode = (string) ($this->filters['level_code'] ?? '');
        if ($levelCode !== '') {
            self::scopeToLevelCode($query, $levelCode);
        }

        $skemas = array_values(array_filter(array_map('strval', (array) ($this->filters['skema'] ?? [])), fn (string $skema): bool => $skema !== ''));
        if ($skemas !== []) {
            $this->applySkemaFilter($query, $skemas);
        }

        // ponytail: filter level via whereIn; upgrade to taxonomy group when nested levels exist.
        $levels = $this->filters['levels'] ?? $this->filters['level'] ?? 'all';
        if (is_string($levels) && $levels !== 'all') {
            $levels = [$levels];
        }
        if (is_array($levels)) {
            $levelIds = array_values(array_filter(array_map('intval', $levels), fn (int $id): bool => $id > 0));
            if ($levelIds !== []) {
                $query->whereHas('assessmentSession', fn (Builder $session) => $session->whereIn('questionnaire_level_id', $levelIds));
            }
        }

        // ponytail: filter program via whereIn; upgrade to cohort/batch tag when cross-year grouping is added.
        $programs = $this->filters['programs'] ?? $this->filters['program'] ?? 'all';
        if (is_string($programs) && $programs !== 'all') {
            $programs = [$programs];
        }
        if (is_array($programs)) {
            $programIds = array_values(array_filter(array_map('intval', $programs), fn (int $id): bool => $id > 0));
            if ($programIds !== []) {
                $query->whereIn('assessment_session_id', $programIds);
            }
        }

        if ($this->filters['from'] ?? null) {
            $query->whereRaw(self::EVENT_DATE_SQL.' >= ?', [$this->filters['from']->toDateString()]);
        }
        if ($this->filters['to'] ?? null) {
            $query->whereRaw(self::EVENT_DATE_SQL.' <= ?', [$this->filters['to']->toDateString()]);
        }

        return $query;
    }

    /**
     * Skema diambil dari jawaban responden (hasil impor); bila tidak dijawab, dari Skema Ujian jadwalnya.
     *
     * @param  list<string>  $skemas
     */
    private function applySkemaFilter(Builder $query, array $skemas): void
    {
        $schemeCodes = AssessmentSession::query()
            ->whereNotNull('exam_scheme')
            ->distinct()
            ->pluck('exam_scheme')
            ->filter(fn (string $code): bool => in_array(ExamScheme::labelFor($code), $skemas, true))
            ->values()
            ->all();
        $inSchedule = fn (Builder $session): Builder => $session->whereIn('exam_scheme', $schemeCodes);

        if (! $this->usesAnsweredSkema()) {
            $query->whereHas('assessmentSession', $inSchedule);

            return;
        }

        $query->where(fn (Builder $scoped) => $scoped
            ->whereIn('metadata->execution_type', $skemas)
            ->orWhere(fn (Builder $unanswered) => $unanswered
                ->where(fn (Builder $answer) => $answer->whereNull('metadata->execution_type')->orWhere('metadata->execution_type', ''))
                ->whereHas('assessmentSession', $inSchedule)));
    }

    /**
     * Hanya kuesioner Non Level 1 yang menanyakan skema; pada level lain kolom itu berisi nama pelaksana.
     */
    private function usesAnsweredSkema(): bool
    {
        return in_array((string) ($this->filters['level_code'] ?? ''), ['', NonLevelOneClusterCatalog::LEVEL_CODE], true);
    }

    /**
     * Mode pelaksanaan. Kuesioner Non Level 1 menyimpan "Lokasi Pelaksanaan Ujian" Online/Offline per
     * jawaban; laporan lain memakai mode jadwal lama (online / ujian daerah), tanpa jadwal berjenis TUK.
     */
    private function applyModeFilter(Builder $query, string $mode): void
    {
        $locationValue = $mode === 'online' ? 'online' : 'offline';
        $tukTypes = array_keys(TukType::options());
        $isNonLevelOne = ($this->filters['level_code'] ?? '') === NonLevelOneClusterCatalog::LEVEL_CODE;
        $sessionModes = match (true) {
            ! $isNonLevelOne => [$mode],
            $mode === 'online' => TukType::onlineValues(),
            default => ['ujian_daerah', ...array_diff($tukTypes, TukType::onlineValues())],
        };

        if (! $isNonLevelOne) {
            $query->whereDoesntHave('assessmentSession', fn (Builder $session) => $session->whereIn('delivery_mode', $tukTypes));
        }

        $query->where(fn (Builder $scoped) => $scoped
            ->whereRaw('LOWER(TRIM(location)) = ?', [$locationValue])
            ->orWhere(fn (Builder $bySession) => $bySession
                ->where(fn (Builder $location) => $location->whereNull('location')->orWhereRaw("LOWER(TRIM(location)) NOT IN ('online', 'offline')"))
                ->whereHas('assessmentSession', fn (Builder $session) => $session->whereIn('delivery_mode', $sessionModes))));
    }

    /**
     * Laporan per Google Form dikunci ke satu level. Level 1 juga memuat data lama tanpa level/sesi
     * (hasil impor sebelum level diatur); level lain hanya data sesi berlevel tersebut.
     */
    public static function scopeToLevelCode(Builder $query, string $levelCode): void
    {
        if ($levelCode === LevelOneClusterCatalog::LEVEL_CODE) {
            $query->where(fn (Builder $scoped) => $scoped
                ->whereNull('assessment_session_id')
                ->orWhereHas('assessmentSession', fn (Builder $session) => $session
                    ->whereNull('questionnaire_level_id')
                    ->orWhereHas('questionnaireLevel', fn (Builder $level) => $level->where('code', $levelCode))));

            return;
        }

        $query->whereHas('assessmentSession.questionnaireLevel', fn (Builder $level) => $level->where('code', $levelCode));
    }

    /**
     * Skema ujian yang tersedia untuk filter laporan.
     *
     * @return list<string>
     */
    public function skemaOptions(): array
    {
        $filters = $this->filters;
        unset($filters['skema']);

        return (new self($this->audience, $filters))->submissionQuery()
            ->with('assessmentSession:id,exam_scheme')
            ->get(['id', 'metadata', 'assessment_session_id'])
            ->map(function (SurveySubmission $submission): string {
                $answered = $this->usesAnsweredSkema() && is_array($submission->metadata)
                    ? trim((string) ($submission->metadata['execution_type'] ?? ''))
                    : '';
                $scheduled = $submission->assessmentSession?->exam_scheme;

                return $answered === '' && filled($scheduled) ? ExamScheme::labelFor($scheduled) : $answered;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function trend(Builder $base): array
    {
        $from = $this->filters['from'];
        $calendarPeriod = in_array($this->filters['period'] ?? null, ['quarter', 'year'], true);
        $daily = ! $calendarPeriod && $from !== null && $from->diffInDays($this->filters['to'] ?? now()) <= 90;
        $format = $daily ? '%Y-%m-%d' : '%Y-%m';
        $bucketSql = $base->getConnection()->getDriverName() === 'sqlite'
            ? 'strftime(?, '.self::EVENT_DATE_SQL.') as bucket, COUNT(*) as total'
            : 'DATE_FORMAT('.self::EVENT_DATE_SQL.', ?) as bucket, COUNT(*) as total';

        $rows = (clone $base)
            ->whereRaw(self::EVENT_DATE_SQL.' IS NOT NULL')
            ->selectRaw($bucketSql, [$format])
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get();

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            try {
                $date = $daily
                    ? Carbon::createFromFormat('Y-m-d', (string) $row->bucket)
                    : Carbon::createFromFormat('Y-m', (string) $row->bucket);
                $labels[] = $daily ? $date->translatedFormat('d M Y') : $date->translatedFormat('M Y');
            } catch (\Throwable) {
                $labels[] = (string) $row->bucket;
            }
            $values[] = (int) $row->total;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function breakdown(Builder $base, string $column, int $limit = 10): array
    {
        $query = (clone $base)
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->selectRaw("{$column} as label, COUNT(*) as total")
            ->groupBy($column)
            ->orderByDesc('total');

        $allRows = $query->get();
        $rows = $limit > 0 ? $allRows->take($limit) : $allRows;

        return [
            'labels' => $rows->pluck('label')->map(fn ($label): string => (string) $label)->values()->all(),
            'values' => $rows->pluck('total')->map(fn ($total): int => (int) $total)->values()->all(),
            'category_total' => $allRows->count(),
            'response_total' => (int) $allRows->sum('total'),
        ];
    }

    /**
     * Mengelompokkan data lokasi pelaksanaan (TUK) per pelaksana uji kompetensi
     * untuk mendukung drilldown interaktif pada grafik profil & asal data.
     *
     * @return array<string, array{labels: list<string>, values: list<int>, total: int}>
     */
    private function executionLocations(Builder $base, int $limit = 0): array
    {
        $rows = (clone $base)
            ->whereNotNull('execution_label')
            ->where('execution_label', '!=', '')
            ->whereNotNull('location')
            ->where('location', '!=', '')
            ->selectRaw('execution_label, location, COUNT(*) as total')
            ->groupBy('execution_label', 'location')
            ->orderByDesc('total')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $exec = trim((string) $row->execution_label);
            $loc = trim((string) $row->location);
            $tot = (int) $row->total;

            if ($exec === '' || $loc === '') {
                continue;
            }

            if (! isset($result[$exec])) {
                $result[$exec] = [
                    'labels' => [],
                    'values' => [],
                    'total' => 0,
                ];
            }

            if ($limit <= 0 || count($result[$exec]['labels']) < $limit) {
                $result[$exec]['labels'][] = $loc;
                $result[$exec]['values'][] = $tot;
            }
            $result[$exec]['total'] += $tot;
        }

        $missingLocationCounts = (clone $base)
            ->whereNotNull('execution_label')
            ->where('execution_label', '!=', '')
            ->where(function (Builder $query): void {
                $query->whereNull('location')->orWhere('location', '');
            })
            ->selectRaw('execution_label, COUNT(*) as total')
            ->groupBy('execution_label')
            ->pluck('total', 'execution_label');

        foreach ($missingLocationCounts as $exec => $tot) {
            $exec = trim((string) $exec);
            $count = (int) $tot;
            if ($exec === '' || $count <= 0) {
                continue;
            }
            if (! isset($result[$exec])) {
                $result[$exec] = [
                    'labels' => [],
                    'values' => [],
                    'total' => 0,
                ];
            }
            $result[$exec]['labels'][] = '(Lokasi belum tercatat)';
            $result[$exec]['values'][] = $count;
            $result[$exec]['total'] += $count;
        }

        return $result;
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function issueHandlers(Builder $ids): array
    {
        $rows = SurveySubmissionIssue::query()
            ->where('has_issue', true)
            ->whereIn('survey_submission_id', $ids)
            ->whereNotNull('issue_handler_name')
            ->where('issue_handler_name', '!=', '')
            ->selectRaw('issue_handler_name as label, COUNT(*) as total')
            ->groupBy('issue_handler_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return [
            'labels' => $rows->pluck('label')->map(fn ($label): string => (string) $label)->values()->all(),
            'values' => $rows->pluck('total')->map(fn ($total): int => (int) $total)->values()->all(),
        ];
    }

    /**
     * @return list<array{program: string, handler: ?string, description: string, date: ?string}>
     */
    private function recentIssues(Builder $ids): array
    {
        return SurveySubmissionIssue::query()
            ->with('assessmentSession:id,name')
            ->where('has_issue', true)
            ->whereIn('survey_submission_id', $ids)
            ->whereNotNull('issue_description')
            ->latest('reported_at')
            ->limit(8)
            ->get()
            ->map(fn (SurveySubmissionIssue $issue): array => [
                'program' => (string) ($issue->assessmentSession?->name ?? '—'),
                'handler' => $issue->issue_handler_name ?: null,
                'description' => Str::limit(trim((string) $issue->issue_description), 220),
                'date' => $issue->reported_at?->translatedFormat('d M Y'),
            ])->all();
    }

    /**
     * Pembandingan jumlah peserta terdaftar, hadir (diisi pengawas), dan yang mengisi kuesioner.
     *
     * @param  list<int>  $programIds
     * @return array<string, mixed>
     */
    private function attendance(array $programIds, Builder $base): array
    {
        if ($programIds === []) {
            return ['rows' => [], 'registered' => 0, 'present' => 0, 'participant_responses' => 0, 'matched' => 0, 'unmatched' => 0, 'unrecorded' => 0];
        }

        $participantResponses = SurveySubmission::query()
            ->where('respondent_type', 'peserta')
            ->whereIn('status', ['submitted', 'completed'])
            ->whereNull('voided_at')
            ->whereIn('assessment_session_id', $programIds)
            ->selectRaw('assessment_session_id, COUNT(*) as total')
            ->groupBy('assessment_session_id')
            ->pluck('total', 'assessment_session_id');

        $audienceResponses = (clone $base)
            ->whereIn('assessment_session_id', $programIds)
            ->selectRaw('assessment_session_id, COUNT(*) as total')
            ->groupBy('assessment_session_id')
            ->pluck('total', 'assessment_session_id');

        $sessions = AssessmentSession::query()
            ->whereIn('id', $programIds)
            ->get(['id', 'name', 'registered_participants', 'present_participants', 'is_attendance_matched']);

        $rows = $sessions->map(fn (AssessmentSession $session): array => [
            'name' => (string) $session->name,
            'registered' => $session->registered_participants !== null ? (int) $session->registered_participants : null,
            'present' => $session->present_participants !== null ? (int) $session->present_participants : null,
            'participant_responses' => (int) ($participantResponses[$session->id] ?? 0),
            'audience_responses' => (int) ($audienceResponses[$session->id] ?? 0),
            'matched' => $session->is_attendance_matched,
        ]);

        $chartRows = $rows
            ->filter(fn (array $row): bool => $row['registered'] !== null || $row['present'] !== null)
            ->sortByDesc('registered')
            ->take(12)
            ->values();

        return [
            'rows' => $chartRows->all(),
            'registered' => (int) $rows->sum(fn (array $row): int => (int) $row['registered']),
            'present' => (int) $rows->sum(fn (array $row): int => (int) $row['present']),
            'participant_responses' => (int) $rows->sum('participant_responses'),
            'matched' => $rows->filter(fn (array $row): bool => $row['matched'] === true)->count(),
            'unmatched' => $rows->filter(fn (array $row): bool => $row['matched'] === false)->count(),
            'unrecorded' => $rows->filter(fn (array $row): bool => $row['matched'] === null)->count(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function collectQuestionStats(Builder $ids): array
    {
        $stats = [];

        SurveyAnswer::query()
            ->with(['question.section', 'options'])
            ->whereIn('survey_submission_id', $ids)
            ->chunkById(2000, function (Collection $answers) use (&$stats): void {
                foreach ($answers as $answer) {
                    $question = $answer->question;
                    if (! $question) {
                        continue;
                    }

                    $qid = (int) $question->id;
                    if (! isset($stats[$qid])) {
                        $config = is_array($question->config) ? $question->config : [];
                        $type = (string) $question->type;
                        $stats[$qid] = [
                            'section' => trim((string) ($question->section?->title ?? '')) ?: 'Tanpa bagian',
                            'section_order' => (int) ($question->section?->sort_order ?? 0),
                            'order' => (int) $question->sort_order,
                            'label' => trim(preg_replace('/\s+/u', ' ', strip_tags((string) $question->label)) ?? '') ?: 'Pertanyaan',
                            'type' => $type,
                            'n' => 0,
                            'sum' => 0.0,
                            'count' => 0,
                            'min' => (float) ($config['scale_min'] ?? 1),
                            'max' => (float) ($type === 'rating' ? ($config['rating_max'] ?? 5) : ($config['scale_max'] ?? 5)),
                            'dist' => [],
                            'grid' => [],
                            'grid_rows' => SurveyClusterAssigner::gridRowLabels($config),
                            'cluster_id' => $question->survey_cluster_id ? (int) $question->survey_cluster_id : null,
                            'cluster_config' => SurveyClusterAssigner::clusterConfig($config),
                        ];
                    }

                    $stats[$qid]['n']++;
                    $type = $stats[$qid]['type'];

                    if (in_array($type, self::SCORE_TYPES, true)) {
                        $score = $answer->value_number;
                        if ($score === null && is_numeric($answer->value_text)) {
                            $score = $answer->value_text;
                        }
                        if ($score !== null && is_numeric($score)) {
                            $score = (float) $score;
                            $stats[$qid]['sum'] += $score;
                            $stats[$qid]['count']++;
                            if (in_array($type, self::SCALE_TYPES, true)) {
                                $key = (string) (int) round($score);
                                $stats[$qid]['dist'][$key] = ($stats[$qid]['dist'][$key] ?? 0) + 1;
                            }
                        }
                    } elseif (in_array($type, self::GRID_TYPES, true)) {
                        foreach ((is_array($answer->value_json) ? $answer->value_json : []) as $rowLabel => $choices) {
                            $rowLabel = trim((string) $rowLabel);
                            foreach ((array) $choices as $choice) {
                                $choice = is_scalar($choice) ? trim((string) $choice) : '';
                                if ($rowLabel !== '' && $choice !== '') {
                                    $stats[$qid]['grid'][$rowLabel][$choice] = ($stats[$qid]['grid'][$rowLabel][$choice] ?? 0) + 1;
                                }
                            }
                        }
                    } elseif (in_array($type, self::CHOICE_TYPES, true)) {
                        $labels = $answer->options->pluck('label')->map(fn ($l): string => trim((string) $l))->filter()->all();
                        if ($labels === [] && is_array($answer->value_json)) {
                            $labels = array_values(array_filter(array_map(fn ($v): string => is_scalar($v) ? trim((string) $v) : '', $answer->value_json)));
                        }
                        if ($labels === [] && filled($answer->value_text)) {
                            $labels = [trim((string) $answer->value_text)];
                        }
                        foreach ($labels as $label) {
                            $label = Str::limit($label, 60);
                            $stats[$qid]['dist'][$label] = ($stats[$qid]['dist'][$label] ?? 0) + 1;
                        }
                    }
                }
            });

        uasort($stats, fn (array $a, array $b): int => [$a['section_order'], $a['order']] <=> [$b['section_order'], $b['order']]);

        return $stats;
    }

    /**
     * @param  array<int, array<string, mixed>>  $stats
     * @return list<array<string, mixed>>
     */
    private function buildSections(array $stats): array
    {
        $grouped = [];
        foreach ($stats as $q) {
            $average = $q['count'] > 0 ? round($q['sum'] / $q['count'], 2) : null;
            $index = $this->questionIndex($q);
            $total = array_sum($q['dist']);

            $distribution = [];
            arsort($q['dist']);
            foreach (array_slice($q['dist'], 0, 6, true) as $label => $count) {
                $distribution[] = ['label' => (string) $label, 'count' => (int) $count, 'pct' => $total > 0 ? round($count / $total * 100, 1) : 0.0];
            }

            $grouped[$q['section']]['title'] = $q['section'];
            $grouped[$q['section']]['answer_count'] = ($grouped[$q['section']]['answer_count'] ?? 0) + $q['n'];
            $grouped[$q['section']]['sum'] = ($grouped[$q['section']]['sum'] ?? 0.0) + $q['sum'];
            $grouped[$q['section']]['count'] = ($grouped[$q['section']]['count'] ?? 0) + $q['count'];
            if ($index !== null) {
                $grouped[$q['section']]['indexes'][] = $index;
            }
            $grouped[$q['section']]['questions'][] = [
                'label' => $q['label'],
                'type' => $this->typeLabel((string) $q['type']),
                'answer_count' => (int) $q['n'],
                'average_score' => $average,
                'index' => $index,
                'distribution' => $distribution,
            ];
        }

        return array_values(array_map(fn (array $s): array => [
            'title' => $s['title'],
            'answer_count' => (int) $s['answer_count'],
            'average_score' => $s['count'] > 0 ? round($s['sum'] / $s['count'], 2) : null,
            'index' => isset($s['indexes']) ? round(array_sum($s['indexes']) / count($s['indexes']), 1) : null,
            'questions' => $s['questions'],
        ], $grouped));
    }

    /**
     * Laporan dikelompokkan per kluster menurut skema kluster jenis responden ini (menu Skema Kluster).
     * Skema dipilih dari filter level: satu level → skema level tersebut (atau skema tanpa level);
     * tanpa filter level → skema berlevel dengan urutan level terendah (mis. Level 1), dan data
     * dibatasi ke level tersebut (termasuk data yang levelnya belum diisi).
     *
     * @param  array<int, array<string, mixed>>  $questionStats
     * @return array{0: string, 1: list<array<string, mixed>>, 2: string|null, 3: list<array<string, mixed>>, 4: SurveyClusterScheme|null}
     */
    private function buildClusterSections(array $questionStats, Builder $base): array
    {
        [$scheme, $scope] = $this->resolveClusterScheme($questionStats);
        if ($scheme === null || $questionStats === []) {
            return ['section', [], null, [], null];
        }

        if ($scope === self::CLUSTER_SCOPE_DEFAULT && $scheme->questionnaire_level_id !== null) {
            $questionStats = $this->collectQuestionStats($this->scopeToSchemeLevel($base, $scheme)->select('survey_submissions.id'));
        }

        [$sections, $infoRows] = $this->clusterSectionsForScheme($scheme, $questionStats);
        $schemeClusterIds = $scheme->clusters->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $this->unclusteredQuestionCount = count(array_filter($questionStats, fn (array $q): bool => in_array($q['type'], [...self::CHOICE_TYPES, ...self::SCALE_TYPES, ...self::GRID_TYPES], true)
            && ! in_array((int) ($q['cluster_id'] ?? 0), $schemeClusterIds, true)));
        if ($sections === []) {
            return ['section', [], null, [], null];
        }

        return ['cluster', $sections, $scope, $infoRows, $scheme];
    }

    /**
     * Ringkasan kluster saja (tanpa grafik, profil, dan kendala) untuk indeks lintas jenis responden
     * seperti IPS PBJ. Cakupan data sama dengan panel kluster pada laporan per jenis responden.
     *
     * @return array{scheme: SurveyClusterScheme|null, scheme_code: string|null, responses: int, sections: list<array<string, mixed>>}
     */
    public function clusterSummary(): array
    {
        $base = $this->submissionQuery();
        $questionStats = ($this->filters['level_code'] ?? '') !== ''
            ? $this->collectQuestionStats((clone $base)->select('survey_submissions.id'))
            : null;
        [$scheme, $scope] = $this->resolveClusterScheme($questionStats ?? []);
        if ($scheme === null) {
            return ['scheme' => null, 'scheme_code' => null, 'responses' => 0, 'sections' => []];
        }

        if ($scope === self::CLUSTER_SCOPE_DEFAULT && $scheme->questionnaire_level_id !== null) {
            $base = $this->scopeToSchemeLevel($base, $scheme);
        }

        $responses = (clone $base)->count();
        $sections = $responses > 0
            ? $this->clusterSectionsForScheme($scheme, $questionStats ?? $this->collectQuestionStats((clone $base)->select('survey_submissions.id')))[0]
            : [];

        return ['scheme' => $scheme, 'scheme_code' => $scheme->code, 'responses' => $responses, 'sections' => $sections];
    }

    /**
     * Membatasi data ke level skema (termasuk data yang levelnya belum diisi) saat filter level kosong.
     */
    private function scopeToSchemeLevel(Builder $base, SurveyClusterScheme $scheme): Builder
    {
        $levelId = (int) $scheme->questionnaire_level_id;

        return (clone $base)->where(fn (Builder $query) => $query
            ->whereNull('assessment_session_id')
            ->orWhereHas('assessmentSession', fn (Builder $session) => $session
                ->whereNull('questionnaire_level_id')
                ->orWhere('questionnaire_level_id', $levelId)));
    }

    /**
     * Skema untuk laporan yang dikunci ke satu level: skema yang dipakai template responden, yaitu yang
     * paling banyak memuat pertanyaan terjawab. Bila sama atau belum ada, didahulukan skema level ini,
     * lalu skema untuk semua kuesioner.
     *
     * @param  array<int, array<string, mixed>>  $questionStats
     */
    private function clusterSchemeForLevel(string $levelCode, array $questionStats): ?SurveyClusterScheme
    {
        $priority = fn (SurveyClusterScheme $scheme): int => match (true) {
            $scheme->level?->code === $levelCode => 0,
            $scheme->questionnaire_level_id === null => 1,
            default => 2,
        };
        $schemes = SurveyClusterScheme::query()
            ->active()
            ->forAudience($this->audience)
            ->with(['level', 'clusters'])
            ->orderBy('id')
            ->get()
            ->sortBy($priority)
            ->values();
        $questionsPerCluster = array_count_values(array_filter(array_column($questionStats, 'cluster_id')));
        $usage = $schemes->map(fn (SurveyClusterScheme $scheme): int => (int) $scheme->clusters->sum(
            fn (SurveyCluster $cluster): int => $questionsPerCluster[$cluster->id] ?? 0,
        ));

        if ((int) $usage->max() > 0) {
            return $schemes[$usage->search($usage->max(), true)];
        }

        return $schemes->first(fn (SurveyClusterScheme $scheme): bool => $priority($scheme) < 2);
    }

    /**
     * @param  array<int, array<string, mixed>>  $questionStats
     * @return array{0: SurveyClusterScheme|null, 1: string|null}
     */
    private function resolveClusterScheme(array $questionStats = []): array
    {
        $levelCode = (string) ($this->filters['level_code'] ?? '');
        if ($levelCode !== '') {
            $scheme = $this->clusterSchemeForLevel($levelCode, $questionStats);

            return [$scheme, $scheme ? self::CLUSTER_SCOPE_FILTERED : null];
        }

        $levels = $this->filters['levels'] ?? $this->filters['level'] ?? 'all';
        if (is_string($levels)) {
            $levels = $levels === 'all' ? [] : [$levels];
        }
        $levelIds = array_values(array_unique(array_filter(array_map('intval', (array) $levels), fn (int $id): bool => $id > 0)));

        $schemes = SurveyClusterScheme::query()
            ->active()
            ->forAudience($this->audience)
            ->with(['level', 'clusters'])
            ->orderBy('id')
            ->get();
        if ($schemes->isEmpty()) {
            return [null, null];
        }

        $generalScheme = $schemes->firstWhere('questionnaire_level_id', null);

        if ($levelIds === []) {
            $defaultScheme = $schemes
                ->filter(fn (SurveyClusterScheme $scheme): bool => $scheme->questionnaire_level_id !== null && $scheme->level !== null)
                ->sortBy(fn (SurveyClusterScheme $scheme): string => sprintf('%010d-%010d', (int) $scheme->level->sort_order, $scheme->id))
                ->first() ?? $generalScheme;

            return [$defaultScheme, $defaultScheme ? self::CLUSTER_SCOPE_DEFAULT : null];
        }

        $scheme = count($levelIds) === 1
            ? ($schemes->firstWhere('questionnaire_level_id', $levelIds[0]) ?? $generalScheme)
            : $generalScheme;

        return [$scheme, $scheme ? self::CLUSTER_SCOPE_FILTERED : null];
    }

    /**
     * Teks panel kluster yang ditampilkan pada grafik terpadu; null untuk pengelompokan per bagian.
     *
     * @return array{overline: string, title: string, subtitle: string, sheet: string, cluster_metric: string, cluster_formula: string, scope_note: string|null}|null
     */
    private function sectionGroupingMeta(?SurveyClusterScheme $scheme, ?string $scope = null): ?array
    {
        if ($scheme === null) {
            return null;
        }

        $meta = $scheme->reportMeta();
        $meta['scope_note'] = $scope === self::CLUSTER_SCOPE_DEFAULT && $scheme->level !== null
            ? "Filter level belum dipilih: kluster dihitung dari data pelaksanaan {$scheme->level->name} (termasuk data tanpa level)."
            : null;
        $meta['unclustered_note'] = $this->unclusteredQuestionCount > 0
            ? "{$this->unclusteredQuestionCount} pertanyaan pilihan/skala belum masuk kluster \"{$scheme->name}\" sehingga tidak ikut dihitung. Atur kluster di editor template."
            : null;

        return $meta;
    }

    /**
     * Data asal butir kluster untuk tabel rincian format Excel: bagian pertanyaan, urutan, dan teks kolom Kluster.
     *
     * @param  array<string, mixed>  $q
     * @return array{plain_label: string, section: string, section_order: int, order: int, grid_row_index: int|null, cluster_label: string}
     */
    private function clusterDetailContext(array $q, string $clusterLabel): array
    {
        return [
            'plain_label' => (string) $q['label'],
            'section' => (string) ($q['section'] ?? 'Tanpa bagian'),
            'section_order' => (int) ($q['section_order'] ?? 0),
            'order' => (int) ($q['order'] ?? 0),
            'grid_row_index' => isset($q['grid_row_index']) ? (int) $q['grid_row_index'] : null,
            'cluster_label' => $clusterLabel,
        ];
    }

    /**
     * Butir per kluster pada skema. Pertanyaan yang sama dari beberapa versi template (kode butir
     * sama) digabung. Butir "informasi" hanya tampil di rincian (sebaran jawaban) tanpa dinilai.
     *
     * @param  array<int, array<string, mixed>>  $stats
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function clusterSectionsForScheme(SurveyClusterScheme $scheme, array $stats): array
    {
        $clusters = $scheme->clusters->keyBy('id');
        $entries = [];

        foreach ($this->expandGridRows($stats) as $q) {
            $cluster = $clusters->get((int) ($q['cluster_id'] ?? 0));
            if (! $cluster) {
                continue;
            }

            $config = $q['cluster_config'] ?? [];
            $rowOffset = (int) ($q['grid_row_offset'] ?? 0);
            $code = filled($config[SurveyCluster::CONFIG_ITEM] ?? null)
                ? SurveyClusterAssigner::offsetItemCode((string) $config[SurveyCluster::CONFIG_ITEM], $rowOffset)
                : '';
            $key = $cluster->id.'|'.($code !== '' ? $code : Str::lower((string) $q['label']));

            if (isset($entries[$key])) {
                $entries[$key]['n'] += (int) $q['n'];
                $entries[$key]['sum'] += (float) $q['sum'];
                $entries[$key]['count'] += (int) $q['count'];
                foreach ($q['dist'] as $label => $count) {
                    $entries[$key]['dist'][$label] = ($entries[$key]['dist'][$label] ?? 0) + (int) $count;
                }

                continue;
            }

            $entries[$key] = [
                ...$q,
                'cluster_id' => (int) $cluster->id,
                'cluster_code' => (string) $cluster->code,
                'scoring' => (string) ($config[SurveyCluster::CONFIG_SCORING] ?? SurveyCluster::defaultScoringFor((string) $q['type'])),
                'expected' => (string) ($config[SurveyCluster::CONFIG_EXPECTED] ?? YesNoAnswer::YES),
                'item_code' => $code,
                'item_order' => isset($config[SurveyCluster::CONFIG_ORDER]) ? (int) $config[SurveyCluster::CONFIG_ORDER] + $rowOffset : null,
                'cluster_label' => (string) ($config[SurveyCluster::CONFIG_LABEL] ?? $cluster->name),
            ];
        }

        $clusterItems = [];
        $infoRows = [];

        foreach ($entries as $entry) {
            $context = [
                ...$this->clusterDetailContext($entry, $entry['cluster_label']),
                'item_code' => $entry['item_code'],
                'cluster_code' => $entry['cluster_code'],
            ];
            if ($scheme->numbering === SurveyClusterScheme::NUMBERING_SECTION) {
                $context['aspect'] = $entry['section'];
            }

            if ($entry['scoring'] === SurveyCluster::SCORING_INFO) {
                if (in_array($entry['type'], self::CHOICE_TYPES, true)) {
                    $infoRows[] = [...$this->choiceDetailRow($entry), ...$context];
                }

                continue;
            }

            $number = is_numeric($entry['item_code']) ? (int) $entry['item_code'] : $entry['item_order'];
            $displayLabel = $entry['item_code'] !== '' ? $entry['item_code'].'. '.$entry['label'] : (string) $entry['label'];

            $question = $entry['scoring'] === SurveyCluster::SCORING_YES_NO
                ? $this->yesNoClusterQuestion($number, $displayLabel, $entry, $entry['expected'])
                : $this->scaleClusterQuestionFor($scheme, $entry, $number, $displayLabel);

            if ($question === null) {
                continue;
            }

            $sortKey = $entry['item_order'] !== null
                ? sprintf('0|%010d|%04d', $entry['item_order'], (int) ($entry['grid_row_index'] ?? 0))
                : sprintf('1|%06d|%06d|%04d', (int) $entry['section_order'], (int) $entry['order'], (int) ($entry['grid_row_index'] ?? 0));

            $clusterItems[$entry['cluster_id']][$sortKey] = [...$question, ...$context];
        }

        $clusterTitles = $scheme->clusters->mapWithKeys(fn (SurveyCluster $cluster): array => [$cluster->id => $cluster->name])->all();

        return [$this->assembleClusterSections($clusterTitles, $clusterItems), $infoRows];
    }

    /**
     * Butir skala: skala linier/rating memakai nilai angkanya; pilihan/kisi memakai bobot jawaban
     * berlabel pada skema (mis. "Setuju" = 3).
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>|null
     */
    private function scaleClusterQuestionFor(SurveyClusterScheme $scheme, array $entry, ?int $number, string $displayLabel): ?array
    {
        $isNumericScale = in_array($entry['type'], self::SCALE_TYPES, true);
        $scaleMax = $isNumericScale && (int) $entry['max'] > 0 ? (int) $entry['max'] : (int) $scheme->scale_max;
        if ($scaleMax <= 0) {
            return null;
        }

        $quantities = array_fill(1, $scaleMax, 0);
        foreach ($entry['dist'] as $answerLabel => $count) {
            $weight = $isNumericScale
                ? (is_numeric($answerLabel) ? (int) round((float) $answerLabel) : null)
                : $scheme->answerWeight((string) $answerLabel);

            if ($weight !== null && $weight >= 1 && $weight <= $scaleMax) {
                $quantities[$weight] += (int) $count;
            }
        }

        return $this->scaleClusterQuestion($number, $displayLabel, (string) $entry['type'], $quantities, $scaleMax);
    }

    /**
     * Sebaran jawaban butir pilihan yang ditampilkan di rincian tanpa dinilai.
     *
     * @param  array<string, mixed>  $q
     * @return array<string, mixed>
     */
    private function choiceDetailRow(array $q): array
    {
        $total = (int) $q['n'];
        $responses = [];
        $dist = $q['dist'];
        arsort($dist);
        foreach ($dist as $label => $count) {
            $responses[] = ['label' => (string) $label, 'count' => (int) $count, 'pct' => $total > 0 ? round($count / $total * 100, 1) : 0.0];
        }

        return [
            'number' => null,
            'kind' => 'choice',
            'answer_count' => $total,
            'distribution' => $responses,
        ];
    }

    /**
     * Rincian "Hasil berdasarkan bagian pertanyaan" dengan format rekap Excel:
     * butir skala → Bobot, Kuantitas, Total, Rata2; butir Ya/Tidak → Respon, Jumlah, %, Simpulan;
     * keduanya disertai kolom Kluster, lalu ringkasan nilai tiap kluster.
     *
     * @param  list<array<string, mixed>>  $clusterSections
     * @param  list<array<string, mixed>>  $unscoredRows
     * @return array{sheet: string, tables: list<array{title: string, has_scale: bool, rows: list<array<string, mixed>>}>, clusters: list<array<string, mixed>>}|null
     */
    private function levelOneDetail(?SurveyClusterScheme $scheme, array $clusterSections, array $unscoredRows = []): ?array
    {
        if ($scheme === null || $clusterSections === []) {
            return null;
        }

        $rows = [...array_merge(...array_column($clusterSections, 'questions')), ...$unscoredRows];
        usort($rows, fn (array $a, array $b): int => [$a['section_order'], $a['order'], $a['grid_row_index'] ?? 0]
            <=> [$b['section_order'], $b['order'], $b['grid_row_index'] ?? 0]);

        $numberPerSection = $scheme->numbering === SurveyClusterScheme::NUMBERING_SECTION;
        $tables = [];
        $questionCounter = 0;
        $lastQuestionKey = null;

        foreach ($rows as $row) {
            $title = $row['section'];
            if (! isset($tables[$title])) {
                $tables[$title] = ['title' => $title, 'has_scale' => false, 'rows' => []];
                if ($numberPerSection) {
                    $questionCounter = 0;
                }
            }

            $questionKey = $row['section_order'].'|'.$row['order'];
            if ($questionKey !== $lastQuestionKey) {
                $questionCounter++;
                $lastQuestionKey = $questionKey;
            }

            $useCounter = $numberPerSection || ($row['item_code'] ?? '') === '';
            $number = $useCounter ? (string) $questionCounter : (string) $row['item_code'];
            if ($useCounter && $row['grid_row_index'] !== null) {
                $number .= '.'.$row['grid_row_index'];
            }

            $tables[$title]['has_scale'] = $tables[$title]['has_scale'] || $row['kind'] !== 'yes_no';
            $tables[$title]['rows'][] = $this->levelOneDetailRow($row, $number);
        }

        return [
            'sheet' => $scheme->reportMeta()['sheet'],
            'tables' => array_values($tables),
            'clusters' => array_map(fn (array $cluster): array => [
                'title' => $cluster['title'],
                'question_count' => count($cluster['questions']),
                'average_score' => $cluster['average_score'],
                'value' => $cluster['index'],
                'metric' => $cluster['average_score'] !== null ? 'Rata-rata ÷ bobot maks.' : 'Rata-rata simpulan',
            ], $clusterSections),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function levelOneDetailRow(array $row, string $number): array
    {
        $base = [
            'number' => $number,
            'label' => $row['plain_label'],
            'kind' => $row['kind'],
            'cluster' => $row['cluster_label'],
            'answer_count' => (int) $row['answer_count'],
        ];

        return match ($row['kind']) {
            'scale' => $base + [
                'weights' => array_map(fn (array $weight): array => [
                    'label' => $weight['label'],
                    'quantity' => (int) $weight['count'],
                    'total' => (int) $weight['label'] * (int) $weight['count'],
                ], $row['distribution']),
                'score_total' => (float) $row['total_score'],
                'average' => $row['average_score'],
            ],
            'yes_no' => $base + [
                'responses' => $row['distribution'],
                'conclusion' => $row['index'],
                'expected_answer' => $row['expected_answer'],
            ],
            default => $base + [
                'responses' => $row['distribution'],
            ],
        };
    }

    /**
     * Statistik pertanyaan pilihan/skala apa adanya, ditambah satu entri per baris kisi
     * dengan label "{pertanyaan} [{baris}]" seperti judul kolom hasil Google Form.
     *
     * @param  array<int, array<string, mixed>>  $stats
     * @return list<array<string, mixed>>
     */
    private function expandGridRows(array $stats): array
    {
        $entries = [];

        foreach ($stats as $q) {
            if (in_array($q['type'], self::GRID_TYPES, true)) {
                // Urutan baris mengikuti pengaturan kisi pada template (baris tak dikenal di akhir).
                $configuredRows = array_map(fn (string $row): string => Str::lower($row), $q['grid_rows'] ?? []);
                $rowLabels = array_keys($q['grid']);
                $positionOf = function (string $rowLabel) use ($configuredRows): ?int {
                    $position = array_search(Str::lower(trim($rowLabel)), $configuredRows, true);

                    return $position === false ? null : (int) $position;
                };
                usort($rowLabels, fn ($a, $b): int => [$positionOf((string) $a) ?? PHP_INT_MAX, array_search($a, array_keys($q['grid']), true)]
                    <=> [$positionOf((string) $b) ?? PHP_INT_MAX, array_search($b, array_keys($q['grid']), true)]);

                foreach ($rowLabels as $rowIndex => $rowLabel) {
                    $choices = $q['grid'][$rowLabel];
                    $entries[] = [
                        ...$q,
                        'grid_row_index' => $rowIndex + 1,
                        'grid_row_offset' => $positionOf((string) $rowLabel) ?? $rowIndex,
                        'label' => rtrim((string) $q['label']).' ['.$rowLabel.']',
                        'dist' => $choices,
                        'n' => (int) array_sum($choices),
                    ];
                }

                continue;
            }

            if (in_array($q['type'], [...self::CHOICE_TYPES, ...self::SCALE_TYPES], true)) {
                $entries[] = $q;
            }
        }

        return $entries;
    }

    /**
     * Butir skala: kuantitas per bobot, total, dan rata-rata (Rata2); indeks butir = rata-rata ÷ bobot maksimum.
     *
     * @param  array<int, int>  $quantities  bobot => kuantitas
     * @return array<string, mixed>|null
     */
    private function scaleClusterQuestion(?int $number, string $label, string $type, array $quantities, int $scaleMax): ?array
    {
        $answerCount = (int) array_sum($quantities);
        if ($answerCount === 0 || $scaleMax <= 0) {
            return null;
        }

        $totalScore = 0;
        $distribution = [];
        foreach ($quantities as $weight => $quantity) {
            $totalScore += $weight * $quantity;
            $distribution[] = [
                'label' => (string) $weight,
                'count' => (int) $quantity,
                'pct' => round($quantity / $answerCount * 100, 1),
            ];
        }

        $average = $totalScore / $answerCount;

        return [
            'number' => $number,
            'label' => $label,
            'kind' => 'scale',
            'type' => $this->typeLabel($type),
            'answer_count' => $answerCount,
            'total_score' => (float) $totalScore,
            'average_score' => round($average, 2),
            'scale_max' => $scaleMax,
            'index' => round(max(0.0, min(100.0, $average / $scaleMax * 100)), 1),
            'distribution' => $distribution,
        ];
    }

    /**
     * Butir Ya/Tidak: jumlah & persentase serta simpulan (% jawaban yang diharapkan). Butir skala
     * (mis. template lama 1–4 Sangat Tidak Setuju–Sangat Setuju) dihitung "Ya" bila skornya di atas
     * titik tengah skala.
     *
     * @param  array<string, mixed>  $q
     * @return array<string, mixed>|null
     */
    private function yesNoClusterQuestion(?int $number, string $label, array $q, string $expectedAnswer): ?array
    {
        $isScale = in_array($q['type'], self::SCALE_TYPES, true);
        $midpoint = ($q['min'] + $q['max']) / 2;
        $yesCount = 0;
        $noCount = 0;

        foreach ($q['dist'] as $answerLabel => $count) {
            $answer = $isScale
                ? (is_numeric($answerLabel) ? ((float) $answerLabel > $midpoint ? YesNoAnswer::YES : YesNoAnswer::NO) : null)
                : YesNoAnswer::normalize((string) $answerLabel);

            if ($answer === YesNoAnswer::YES) {
                $yesCount += (int) $count;
            } elseif ($answer === YesNoAnswer::NO) {
                $noCount += (int) $count;
            }
        }

        $total = $yesCount + $noCount;
        if ($total === 0) {
            return null;
        }

        $yesPct = round($yesCount / $total * 100, 1);
        $noPct = round($noCount / $total * 100, 1);
        $expectsYes = $expectedAnswer === YesNoAnswer::YES;

        return [
            'number' => $number,
            'label' => $label,
            'kind' => 'yes_no',
            'type' => $this->typeLabel((string) $q['type']),
            'answer_count' => $total,
            'average_score' => null,
            'index' => $expectsYes ? $yesPct : $noPct,
            'expected_answer' => $expectsYes ? 'Ya' : 'Tidak',
            'distribution' => [
                ['label' => 'Ya', 'count' => $yesCount, 'pct' => $yesPct],
                ['label' => 'Tidak', 'count' => $noCount, 'pct' => $noPct],
            ],
        ];
    }

    /**
     * Menyusun kluster sesuai urutan definisi. Kluster butir skala: rata-rata dari rata-rata butir
     * ÷ bobot maksimum; kluster butir Ya/Tidak: rata-rata simpulan butir.
     *
     * @param  array<int|string, string>  $clusters  kunci kluster => nama
     * @param  array<int|string, array<string, array<string, mixed>>>  $clusterItems
     * @return list<array<string, mixed>>
     */
    private function assembleClusterSections(array $clusters, array $clusterItems): array
    {
        $sections = [];

        foreach ($clusters as $clusterKey => $clusterTitle) {
            $questions = $clusterItems[$clusterKey] ?? [];
            if ($questions === []) {
                continue;
            }

            ksort($questions);
            $questions = array_values($questions);
            $isScaleCluster = array_filter($questions, fn (array $question): bool => $question['kind'] !== 'scale') === [];

            if ($isScaleCluster) {
                $clusterAverage = array_sum(array_column($questions, 'average_score')) / count($questions);
                $averageScore = round($clusterAverage, 2);
                $index = round($clusterAverage / (int) $questions[0]['scale_max'] * 100, 1);
            } else {
                $averageScore = null;
                $index = round(array_sum(array_column($questions, 'index')) / count($questions), 1);
            }

            $sections[] = [
                'title' => $clusterTitle,
                'answer_count' => (int) array_sum(array_column($questions, 'answer_count')),
                'average_score' => $averageScore,
                'index' => $index,
                'questions' => $questions,
            ];
        }

        return $sections;
    }

    /**
     * Indeks kepuasan (0-100) dari rata-rata skala terhadap rentang skala butir.
     *
     * @param  array<string, mixed>  $q
     */
    private function questionIndex(array $q): ?float
    {
        if (! in_array($q['type'], self::SCALE_TYPES, true) || $q['count'] === 0 || $q['max'] <= $q['min']) {
            return null;
        }

        $average = $q['sum'] / $q['count'];

        return round(max(0.0, min(100.0, ($average - $q['min']) / ($q['max'] - $q['min']) * 100)), 1);
    }

    /**
     * @param  array<int, array<string, mixed>>  $stats
     * @return list<array<string, mixed>>
     */
    private function scaleQuestions(array $stats): array
    {
        $items = [];
        foreach ($stats as $q) {
            $index = $this->questionIndex($q);
            if ($index === null) {
                continue;
            }
            $items[] = [
                'label' => (string) $q['label'],
                'average' => round($q['sum'] / $q['count'], 2),
                'index' => $index,
                'min' => (int) $q['min'],
                'max' => (int) $q['max'],
                'dist' => $q['dist'],
            ];
        }

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $scaleQuestions
     * @return array{labels: list<string>, values: list<float>}
     */
    private function rankedQuestions(array $scaleQuestions): array
    {
        $sorted = collect($scaleQuestions)->sortBy('index')->take(10)->values();

        return [
            'labels' => $sorted->pluck('label')->all(),
            'values' => $sorted->pluck('index')->all(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $scaleQuestions
     * @return array{categories: list<string>, series: list<array{name: string, data: list<int>}>}
     */
    private function stackedScale(array $scaleQuestions): array
    {
        $questions = array_slice($scaleQuestions, 0, 20);
        if ($questions === []) {
            return ['categories' => [], 'series' => []];
        }

        $min = min(array_column($questions, 'min'));
        $max = max(array_column($questions, 'max'));
        $series = [];
        for ($value = $min; $value <= $max; $value++) {
            $series[] = [
                'name' => (string) $value,
                'data' => array_map(fn (array $q): int => (int) ($q['dist'][(string) $value] ?? 0), $questions),
            ];
        }

        return ['categories' => array_column($questions, 'label'), 'series' => $series];
    }

    /**
     * @param  array<int, array<string, mixed>>  $stats
     * @return array{categories: list<string>, series: list<array{name: string, data: list<int>}>}
     */
    private function stackedChoices(array $stats): array
    {
        $questions = array_values(array_filter($stats, fn (array $q): bool => in_array($q['type'], self::CHOICE_TYPES, true) && $q['dist'] !== []));
        $questions = array_slice($questions, 0, 20);
        if ($questions === []) {
            return ['categories' => [], 'series' => []];
        }

        $totals = [];
        foreach ($questions as $q) {
            foreach ($q['dist'] as $label => $count) {
                $totals[(string) $label] = ($totals[(string) $label] ?? 0) + $count;
            }
        }
        arsort($totals);
        $topLabels = array_slice(array_keys($totals), 0, 8);

        $series = [];
        foreach ($topLabels as $label) {
            $series[] = [
                'name' => (string) $label,
                'data' => array_map(fn (array $q): int => (int) ($q['dist'][$label] ?? 0), $questions),
            ];
        }
        if (count($totals) > count($topLabels)) {
            $series[] = [
                'name' => 'Lainnya',
                'data' => array_map(fn (array $q): int => (int) array_sum(array_diff_key($q['dist'], array_flip($topLabels))), $questions),
            ];
        }

        return [
            'categories' => array_map(fn (array $q): string => (string) $q['label'], $questions),
            'series' => $series,
        ];
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            'text' => 'Jawaban singkat',
            'textarea' => 'Paragraf',
            'radio' => 'Pilihan ganda',
            'checkbox' => 'Kotak centang',
            'select' => 'Dropdown',
            'linear_scale' => 'Skala linear',
            'rating' => 'Rating',
            'multiple_grid' => 'Kisi pilihan ganda',
            'checkbox_grid' => 'Kisi kotak centang',
            'date' => 'Tanggal',
            'time' => 'Waktu',
            'number' => 'Angka',
            'file' => 'Upload file',
            default => str($type)->replace('_', ' ')->title()->toString(),
        };
    }
}
