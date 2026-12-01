<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\SurveyAnswer;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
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
        $sections = $this->buildSections($questionStats);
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

        if (($this->filters['mode'] ?? 'all') !== 'all') {
            $query->whereHas('assessmentSession', fn (Builder $session) => $session->where('delivery_mode', $this->filters['mode']));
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

        if ($limit > 0) {
            $query->limit($limit);
        }

        $rows = $query->get();

        return [
            'labels' => $rows->pluck('label')->map(fn ($label): string => (string) $label)->values()->all(),
            'values' => $rows->pluck('total')->map(fn ($total): int => (int) $total)->values()->all(),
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
