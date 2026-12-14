<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAnswer;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
use App\Support\PengawasLevelOneClusters;
use App\Support\PesertaLevelOneClusters;
use App\Support\PukLevelOneClusters;
use App\Support\QuestionLabelMatcher;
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

    private const LEVEL_ONE_SCOPE_FILTERED = 'filtered';

    private const LEVEL_ONE_SCOPE_DEFAULT = 'default';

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
        [$sectionGrouping, $clusterSections, $levelOneScope, $unscoredDetailRows] = $this->buildLevelOneClusterSections($questionStats, $base);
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
            'section_grouping_meta' => $this->sectionGroupingMeta($sectionGrouping, $levelOneScope),
            'level_one_detail' => $this->levelOneDetail($sectionGrouping, $clusterSections, $unscoredDetailRows),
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
                            'grid' => [],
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
     * Laporan Penyelenggara, Pengawas, dan Peserta Level 1 dikelompokkan per kluster sesuai rekap
     * Excel (sheet "PUK", "PENGAWAS", dan "PESERTA"). Berlaku saat filter level hanya Level 1, dan
     * juga secara bawaan saat filter level belum dipilih: kluster lalu dihitung dari data
     * pelaksanaan Level 1 (termasuk data yang levelnya belum diisi), tanpa data level lain.
     *
     * @param  array<int, array<string, mixed>>  $questionStats
     * @return array{0: string, 1: list<array<string, mixed>>, 2: string|null, 3: list<array<string, mixed>>}
     */
    private function buildLevelOneClusterSections(array $questionStats, Builder $base): array
    {
        $grouping = match ($this->audience) {
            'pelaksana' => 'puk_cluster',
            'pengawas' => 'pengawas_cluster',
            'peserta' => 'peserta_cluster',
            default => null,
        };

        $scope = $grouping === null ? null : $this->levelOneClusterScope();
        if ($scope === null || $questionStats === []) {
            return ['section', [], null, []];
        }

        if ($scope === self::LEVEL_ONE_SCOPE_DEFAULT) {
            $levelOneId = (int) QuestionnaireLevel::query()->where('code', PukLevelOneClusters::LEVEL_CODE)->value('id');
            $levelOneIds = (clone $base)
                ->where(fn (Builder $query) => $query
                    ->whereNull('assessment_session_id')
                    ->orWhereHas('assessmentSession', fn (Builder $session) => $session
                        ->whereNull('questionnaire_level_id')
                        ->orWhere('questionnaire_level_id', $levelOneId)))
                ->select('survey_submissions.id');
            $questionStats = $this->collectQuestionStats($levelOneIds);
        }

        $sections = match ($grouping) {
            'puk_cluster' => $this->buildPukClusterSections($questionStats),
            'pengawas_cluster' => $this->buildPengawasClusterSections($questionStats),
            'peserta_cluster' => $this->buildPesertaClusterSections($questionStats),
        };

        if ($sections === []) {
            return ['section', [], null, []];
        }

        $unscoredRows = $grouping === 'peserta_cluster' ? $this->pesertaUnscoredDetailRows($questionStats) : [];

        return [$grouping, $sections, $scope, $unscoredRows];
    }

    /**
     * Teks panel kluster yang ditampilkan pada grafik terpadu; null untuk pengelompokan per bagian.
     *
     * @return array{overline: string, title: string, subtitle: string, sheet: string, cluster_metric: string, cluster_formula: string, scope_note: string|null}|null
     */
    private function sectionGroupingMeta(string $sectionGrouping, ?string $scope = null): ?array
    {
        $meta = match ($sectionGrouping) {
            'puk_cluster' => [
                'overline' => 'KLUSTER PUK LEVEL 1',
                'title' => 'Nilai tiap kluster PUK Level 1',
                'subtitle' => 'Kluster Pengawas Ujian, Tata Kelola, dan Sistem sesuai rekap Excel PUK (rata-rata butir ÷ 5). Klik kluster untuk melihat rincian butir.',
                'sheet' => 'PUK',
                'cluster_metric' => 'Nilai kluster',
                'cluster_formula' => 'rata-rata butir ÷ 5',
            ],
            'pengawas_cluster' => [
                'overline' => 'KLUSTER PENGAWAS LEVEL 1',
                'title' => 'Simpulan tiap kluster Pengawas Level 1',
                'subtitle' => 'Kluster Pelaksana Uji Kompetensi dan Level-1 sesuai rekap Excel PENGAWAS. Simpulan butir = % jawaban sesuai harapan (Ya untuk butir 1–4, Tidak untuk butir temuan 5–11). Klik kluster untuk melihat rincian butir.',
                'sheet' => 'PENGAWAS',
                'cluster_metric' => 'Simpulan kluster',
                'cluster_formula' => 'rata-rata simpulan butir',
            ],
            'peserta_cluster' => [
                'overline' => 'KLUSTER PESERTA LEVEL 1',
                'title' => 'Nilai tiap kluster Peserta Level 1',
                'subtitle' => 'Kluster sesuai rekap Excel PESERTA. Butir Ya/Tidak (Pendaftaran, Pelaksana, Pengawas, Sarana & Prasarana) memakai simpulan % jawaban sesuai harapan; butir skala 1–4 (Peserta Tidak Lulus dan Materi) memakai rata-rata ÷ 4. Klik kluster untuk melihat rincian butir.',
                'sheet' => 'PESERTA',
                'cluster_metric' => 'Nilai kluster',
                'cluster_formula' => 'Ya/Tidak: rata-rata simpulan · skala: rata-rata butir ÷ 4',
            ],
            default => null,
        };

        if ($meta === null) {
            return null;
        }

        $meta['scope_note'] = $scope === self::LEVEL_ONE_SCOPE_DEFAULT
            ? 'Filter level belum dipilih: kluster dihitung dari data pelaksanaan Level 1 (termasuk data tanpa level).'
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
     * Butir Peserta yang ditampilkan di rincian tanpa dinilai (sebaran "faktor kelulusan").
     *
     * @param  array<int, array<string, mixed>>  $stats
     * @return list<array<string, mixed>>
     */
    private function pesertaUnscoredDetailRows(array $stats): array
    {
        $rows = [];
        foreach ($stats as $q) {
            if (! in_array($q['type'], self::CHOICE_TYPES, true)
                || QuestionLabelMatcher::match((string) $q['label'], [['label' => PesertaLevelOneClusters::FACTOR_QUESTION]]) === null) {
                continue;
            }

            $total = (int) $q['n'];
            $responses = [];
            arsort($q['dist']);
            foreach ($q['dist'] as $label => $count) {
                $responses[] = ['label' => (string) $label, 'count' => (int) $count, 'pct' => $total > 0 ? round($count / $total * 100, 1) : 0.0];
            }

            $rows[] = [
                'number' => null,
                'kind' => 'choice',
                'answer_count' => $total,
                'distribution' => $responses,
                ...$this->clusterDetailContext($q, PesertaLevelOneClusters::clusters()[PesertaLevelOneClusters::FACTOR_CLUSTER]),
            ];
        }

        return $rows;
    }

    /**
     * Rincian "Hasil berdasarkan bagian pertanyaan" dengan format rekap Excel Level 1:
     * butir skala → Bobot, Kuantitas, Total, Rata2; butir Ya/Tidak → Respon, Jumlah, %, Simpulan;
     * keduanya disertai kolom Kluster, lalu ringkasan nilai tiap kluster.
     *
     * @param  list<array<string, mixed>>  $clusterSections
     * @param  list<array<string, mixed>>  $unscoredRows
     * @return array{sheet: string, tables: list<array{title: string, has_scale: bool, rows: list<array<string, mixed>>}>, clusters: list<array<string, mixed>>}|null
     */
    private function levelOneDetail(string $sectionGrouping, array $clusterSections, array $unscoredRows = []): ?array
    {
        $meta = $this->sectionGroupingMeta($sectionGrouping);
        if ($meta === null || $clusterSections === []) {
            return null;
        }

        $rows = [...array_merge(...array_column($clusterSections, 'questions')), ...$unscoredRows];
        usort($rows, fn (array $a, array $b): int => [$a['section_order'], $a['order'], $a['grid_row_index'] ?? 0]
            <=> [$b['section_order'], $b['order'], $b['grid_row_index'] ?? 0]);

        $numberPerSection = $sectionGrouping === 'peserta_cluster';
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

            $number = $numberPerSection || $row['number'] === null
                ? (string) $questionCounter
                : (string) $row['number'];
            if ($row['grid_row_index'] !== null) {
                $number .= '.'.$row['grid_row_index'];
            }

            $tables[$title]['has_scale'] = $tables[$title]['has_scale'] || $row['kind'] !== 'yes_no';
            $tables[$title]['rows'][] = $this->levelOneDetailRow($row, $number);
        }

        return [
            'sheet' => $meta['sheet'],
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
     * "filtered" bila filter level hanya Level 1, "default" bila filter level belum dipilih
     * (dan Level 1 tersedia), null bila filter memilih level lain.
     */
    private function levelOneClusterScope(): ?string
    {
        $levels = $this->filters['levels'] ?? $this->filters['level'] ?? 'all';
        if (is_string($levels)) {
            $levels = $levels === 'all' ? [] : [$levels];
        }

        $levelIds = array_values(array_unique(array_filter(array_map('intval', (array) $levels), fn (int $id): bool => $id > 0)));
        $levelOneQuery = QuestionnaireLevel::query()->where('code', PukLevelOneClusters::LEVEL_CODE);

        if ($levelIds === []) {
            return $levelOneQuery->exists() ? self::LEVEL_ONE_SCOPE_DEFAULT : null;
        }

        if (count($levelIds) === 1 && $levelOneQuery->whereKey($levelIds[0])->exists()) {
            return self::LEVEL_ONE_SCOPE_FILTERED;
        }

        return null;
    }

    /**
     * Kluster PUK Level 1 seperti sheet "PUK": tiap butir memuat kuantitas per bobot 1–5 dan
     * rata-rata (Rata2); nilai kluster = rata-rata dari rata-rata butir ÷ 5 (disajikan 0–100).
     *
     * @param  array<int, array<string, mixed>>  $stats
     * @return list<array<string, mixed>>
     */
    private function buildPukClusterSections(array $stats): array
    {
        $clusterItems = [];

        foreach ($stats as $q) {
            if (! in_array($q['type'], self::SCALE_TYPES, true) || $q['count'] === 0) {
                continue;
            }

            $item = PukLevelOneClusters::match((string) $q['label']);
            if ($item === null) {
                continue;
            }

            $scaleMax = (int) $q['max'] > 0 ? (int) $q['max'] : PukLevelOneClusters::SCALE_MAX;
            $quantities = [];
            for ($weight = 1; $weight <= $scaleMax; $weight++) {
                $quantities[$weight] = (int) ($q['dist'][(string) $weight] ?? 0);
            }

            $question = $this->scaleClusterQuestion($item['number'], $item['number'].'. '.$q['label'], (string) $q['type'], $quantities, $scaleMax);
            if ($question !== null) {
                $clusterItems[$item['cluster']][$item['number']] = [...$question, ...$this->clusterDetailContext($q, PukLevelOneClusters::clusters()[$item['cluster']])];
            }
        }

        return $this->assembleClusterSections(PukLevelOneClusters::clusters(), $clusterItems);
    }

    /**
     * Kluster Pengawas Level 1 seperti sheet "PENGAWAS": tiap butir memuat jumlah & persentase
     * Ya/Tidak serta simpulan (% jawaban yang diharapkan); nilai kluster = rata-rata simpulan butir.
     *
     * @param  array<int, array<string, mixed>>  $stats
     * @return list<array<string, mixed>>
     */
    private function buildPengawasClusterSections(array $stats): array
    {
        $clusterItems = [];

        foreach ($stats as $q) {
            if (! in_array($q['type'], [...self::CHOICE_TYPES, ...self::SCALE_TYPES], true)) {
                continue;
            }

            $item = PengawasLevelOneClusters::match((string) $q['label']);
            if ($item === null) {
                continue;
            }

            $question = $this->yesNoClusterQuestion($item['number'], $item['number'].'. '.$q['label'], $q, $item['expected']);
            if ($question !== null) {
                $clusterItems[$item['cluster']][$item['number']] = [...$question, ...$this->clusterDetailContext($q, PengawasLevelOneClusters::clusters()[$item['cluster']])];
            }
        }

        return $this->assembleClusterSections(PengawasLevelOneClusters::clusters(), $clusterItems);
    }

    /**
     * Kluster Peserta Level 1 seperti sheet "PESERTA". Butir kisi (grid) Google Form, mis.
     * "Saya sudah optimal dalam: [Persiapan Ujian]", dipecah per baris kisi.
     *
     * @param  array<int, array<string, mixed>>  $stats
     * @return list<array<string, mixed>>
     */
    private function buildPesertaClusterSections(array $stats): array
    {
        $clusterItems = [];

        foreach ($this->expandGridRows($stats) as $q) {
            $item = PesertaLevelOneClusters::match((string) $q['label']);
            if ($item === null) {
                continue;
            }

            $displayLabel = $item['code'].'. '.$q['label'];

            if ($item['kind'] === PesertaLevelOneClusters::KIND_YES_NO) {
                $question = $this->yesNoClusterQuestion($item['number'], $displayLabel, $q, $item['expected'] ?? YesNoAnswer::YES);
            } else {
                $quantities = array_fill(1, PesertaLevelOneClusters::SCALE_MAX, 0);
                foreach ($q['dist'] as $answerLabel => $count) {
                    $weight = PesertaLevelOneClusters::agreementWeight((string) $answerLabel);
                    if ($weight !== null) {
                        $quantities[$weight] += (int) $count;
                    }
                }

                $question = $this->scaleClusterQuestion($item['number'], $displayLabel, (string) $q['type'], $quantities, PesertaLevelOneClusters::SCALE_MAX);
            }

            if ($question !== null) {
                $clusterItems[$item['cluster']][$item['number']] = [
                    ...$question,
                    'aspect' => $item['aspect'],
                    ...$this->clusterDetailContext($q, $item['cluster_label'] ?? PesertaLevelOneClusters::clusters()[$item['cluster']]),
                ];
            }
        }

        return $this->assembleClusterSections(PesertaLevelOneClusters::clusters(), $clusterItems);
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
                foreach (array_keys($q['grid']) as $rowIndex => $rowLabel) {
                    $choices = $q['grid'][$rowLabel];
                    $entries[] = [
                        ...$q,
                        'grid_row_index' => $rowIndex + 1,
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
    private function scaleClusterQuestion(int $number, string $label, string $type, array $quantities, int $scaleMax): ?array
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
    private function yesNoClusterQuestion(int $number, string $label, array $q, string $expectedAnswer): ?array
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
     * @param  array<string, string>  $clusters
     * @param  array<string, array<int, array<string, mixed>>>  $clusterItems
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
