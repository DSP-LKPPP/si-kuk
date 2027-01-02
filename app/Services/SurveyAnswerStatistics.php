<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sebaran jawaban per pertanyaan untuk laporan. Penghitungannya dikerjakan database sehingga jawaban
 * mentah tidak pernah dimuat satu per satu. Dengan rincian bulanan, nilai periode mana pun yang terdiri
 * atas bulan utuh diturunkan dari satu kali penarikan.
 *
 * @phpstan-type AnswerCount array{question: int, bucket: string, first: int, total: int}
 * @phpstan-type AnswerValue array{question: int, bucket: string, first: int, rank: int, total: int, value: mixed}
 */
final class SurveyAnswerStatistics
{
    /** Tanggal pelaksanaan ujian; jika kosong memakai tanggal pengiriman (hasil import lama). */
    public const EVENT_DATE_SQL = 'COALESCE(assessment_date, DATE(submitted_at))';

    public const SCORE_TYPES = ['linear_scale', 'rating', 'number'];

    public const SCALE_TYPES = ['linear_scale', 'rating'];

    public const CHOICE_TYPES = ['radio', 'select', 'checkbox'];

    public const GRID_TYPES = ['multiple_grid', 'checkbox_grid'];

    /** @var array<string, int> jumlah respons per bulan; kunci kosong untuk respons tanpa tanggal */
    private array $responses = [];

    /** @var list<AnswerCount> */
    private array $counts = [];

    /** @var list<AnswerValue> diurutkan menurut kemunculan pertama */
    private array $values = [];

    /** @var Collection<int, SurveyQuestion> */
    private Collection $questions;

    private function __construct(private readonly Builder $submissions, private readonly bool $monthly)
    {
        $this->questions = collect();
        $this->load();
    }

    /**
     * @param  Builder<SurveySubmission>  $submissions
     */
    public static function for(Builder $submissions): self
    {
        return new self($submissions, false);
    }

    /**
     * @param  Builder<SurveySubmission>  $submissions
     */
    public static function monthly(Builder $submissions): self
    {
        return new self($submissions, true);
    }

    /**
     * Periode yang bisa diturunkan dari rincian bulanan: batasnya kosong atau tepat di awal dan akhir bulan.
     */
    public static function coversWholeMonths(?Carbon $from, ?Carbon $to): bool
    {
        return ($from === null || $from->day === 1) && ($to === null || $to->isLastOfMonth());
    }

    public function responses(?Carbon $from = null, ?Carbon $to = null): int
    {
        return (int) array_sum(array_filter(
            $this->responses,
            fn (string|int $bucket): bool => self::inPeriod((string) $bucket, $from, $to),
            ARRAY_FILTER_USE_KEY,
        ));
    }

    /**
     * @return array<int, array<string, mixed>> per id pertanyaan, urut bagian lalu nomor pertanyaan
     */
    public function questions(?Carbon $from = null, ?Carbon $to = null): array
    {
        $stats = [];

        foreach ($this->counts as $count) {
            $question = $this->questions->get($count['question']);
            if ($question === null || ! self::inPeriod($count['bucket'], $from, $to)) {
                continue;
            }

            $stats[$question->id] ??= [...$this->emptyStatistics($question), 'first' => $count['first']];
            $stats[$question->id]['n'] += $count['total'];
            $stats[$question->id]['first'] = min($stats[$question->id]['first'], $count['first']);
        }

        foreach ($this->values as $value) {
            if (isset($stats[$value['question']]) && self::inPeriod($value['bucket'], $from, $to)) {
                self::addValue($stats[$value['question']], $value['value'], $value['total']);
            }
        }

        uasort($stats, fn (array $a, array $b): int => [$a['section_order'], $a['order'], $a['first']] <=> [$b['section_order'], $b['order'], $b['first']]);

        return array_map(function (array $question): array {
            unset($question['first']);

            return $question;
        }, $stats);
    }

    private static function inPeriod(string $bucket, ?Carbon $from, ?Carbon $to): bool
    {
        if ($from === null && $to === null) {
            return true;
        }

        return $bucket !== ''
            && ($from === null || $bucket >= $from->format('Y-m'))
            && ($to === null || $bucket <= $to->format('Y-m'));
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyStatistics(SurveyQuestion $question): array
    {
        $config = is_array($question->config) ? $question->config : [];
        $type = (string) $question->type;

        return [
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

    /**
     * @param  array<string, mixed>  $question
     */
    private static function addValue(array &$question, mixed $value, int $total): void
    {
        if (in_array($question['type'], self::SCORE_TYPES, true)) {
            $question['sum'] += $value * $total;
            $question['count'] += $total;
            if (in_array($question['type'], self::SCALE_TYPES, true)) {
                $key = (string) (int) round($value);
                $question['dist'][$key] = ($question['dist'][$key] ?? 0) + $total;
            }

            return;
        }

        if (in_array($question['type'], self::CHOICE_TYPES, true)) {
            $question['dist'][$value] = ($question['dist'][$value] ?? 0) + $total;

            return;
        }

        foreach ($value as $rowLabel => $choices) {
            $rowLabel = trim((string) $rowLabel);
            foreach ((array) $choices as $choice) {
                $choice = is_scalar($choice) ? trim((string) $choice) : '';
                if ($rowLabel !== '' && $choice !== '') {
                    $question['grid'][$rowLabel][$choice] = ($question['grid'][$rowLabel][$choice] ?? 0) + $total;
                }
            }
        }
    }

    private function load(): void
    {
        $this->responses = DB::query()
            ->fromSub($this->submissionBuckets(), 'submissions')
            ->selectRaw('bucket, COUNT(*) as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();

        if ($this->responses === []) {
            return;
        }

        foreach ($this->answers()->get() as $row) {
            $this->counts[] = ['question' => (int) $row->question_id, 'bucket' => (string) $row->bucket, 'first' => (int) $row->first_id, 'total' => (int) $row->total];
        }

        $this->questions = SurveyQuestion::query()
            ->with('section')
            ->whereKey(array_values(array_unique(array_column($this->counts, 'question'))))
            ->get()
            ->keyBy('id');

        $this->loadScores($this->questionIds(self::SCORE_TYPES));
        $this->loadChoices($this->questionIds(self::CHOICE_TYPES));
        $this->loadGrids($this->questionIds(self::GRID_TYPES));

        usort($this->values, fn (array $a, array $b): int => [$a['first'], $a['rank']] <=> [$b['first'], $b['rank']]);
    }

    /**
     * @param  list<string>  $types
     * @return list<int>
     */
    private function questionIds(array $types): array
    {
        return $this->questions->whereIn('type', $types)->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();
    }

    /**
     * @param  list<int>  $questionIds
     */
    private function loadScores(array $questionIds): void
    {
        if ($questionIds === []) {
            return;
        }

        $rows = $this->answers($questionIds)
            ->addSelect('answers.value_number')
            ->selectRaw('CASE WHEN answers.value_number IS NULL THEN answers.value_text END as text_score')
            ->groupBy('answers.value_number', 'text_score')
            ->get();

        foreach ($rows as $row) {
            $score = $row->value_number ?? $row->text_score;
            if (is_numeric($score)) {
                $this->addRow($row, (float) $score);
            }
        }
    }

    /**
     * Label opsi yang dipilih; jawaban tanpa opsi (mis. isian "Lainnya") memakai teks yang tersimpan.
     *
     * @param  list<int>  $questionIds
     */
    private function loadChoices(array $questionIds): void
    {
        if ($questionIds === []) {
            return;
        }

        $selected = $this->answers($questionIds)
            ->join('survey_answer_options as selected', 'selected.survey_answer_id', '=', 'answers.id')
            ->addSelect('selected.survey_option_id')
            ->groupBy('selected.survey_option_id')
            ->get();
        $labels = DB::table('survey_options')
            ->whereIntegerInRaw('id', $selected->pluck('survey_option_id')->unique()->all())
            ->pluck('label', 'id')
            ->map(fn (mixed $label): string => trim((string) $label));
        $blankOptionIds = $labels->reject(fn (string $label): bool => (bool) $label)->keys()->all();

        foreach ($selected as $row) {
            if ($label = $labels->get($row->survey_option_id)) {
                $this->addRow($row, Str::limit($label, 60), (int) $row->survey_option_id);
            }
        }

        $withoutOption = $this->joinedAnswers($questionIds)
            ->select('answers.id', 'answers.survey_question_id', 'submissions.bucket')
            ->whereNotExists(fn (QueryBuilder $query): QueryBuilder => $query
                ->from('survey_answer_options as selected')
                ->whereColumn('selected.survey_answer_id', 'answers.id')
                ->when($blankOptionIds !== [], fn (QueryBuilder $usable): QueryBuilder => $usable->whereIntegerNotInRaw('selected.survey_option_id', $blankOptionIds)))
            ->limit(PHP_INT_MAX);

        // Batas di atas mencegah MySQL meleburkan subquery, sehingga teks hanya dibaca untuk jawaban tanpa opsi.
        // HEX membedakan huruf besar-kecil dan spasi, yang diabaikan kolasi kolom teks.
        $written = DB::query()
            ->fromSub($withoutOption, 'answers')
            ->join('survey_answers as texts', 'texts.id', '=', 'answers.id')
            ->select('answers.survey_question_id as question_id', 'answers.bucket')
            ->selectRaw('COUNT(*) as total, MIN(answers.id) as first_id')
            ->selectRaw('MIN(texts.value_text) as value_text, MIN(CAST(texts.value_json AS CHAR)) as value_json')
            ->selectRaw('HEX(texts.value_text) as text_key, HEX(CAST(texts.value_json AS CHAR)) as json_key')
            ->groupBy('answers.survey_question_id', 'answers.bucket', 'text_key', 'json_key')
            ->get();

        foreach ($written as $row) {
            foreach (self::writtenLabels($row->value_text, $row->value_json) as $rank => $label) {
                $this->addRow($row, Str::limit($label, 60), $rank);
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function writtenLabels(?string $text, ?string $json): array
    {
        $values = json_decode((string) $json, true);
        $labels = is_array($values)
            ? array_values(array_filter(array_map(fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '', $values)))
            : [];

        return $labels === [] && filled($text) ? [trim((string) $text)] : $labels;
    }

    /**
     * @param  list<int>  $questionIds
     */
    private function loadGrids(array $questionIds): void
    {
        if ($questionIds === []) {
            return;
        }

        $rows = $this->answers($questionIds)
            ->selectRaw('MIN(CAST(answers.value_json AS CHAR)) as value_json, HEX(CAST(answers.value_json AS CHAR)) as json_key')
            ->groupBy('json_key')
            ->get();

        foreach ($rows as $row) {
            $grid = json_decode((string) $row->value_json, true);
            if (is_array($grid)) {
                $this->addRow($row, $grid);
            }
        }
    }

    private function addRow(object $row, mixed $value, int $rank = 0): void
    {
        $this->values[] = [
            'question' => (int) $row->question_id,
            'bucket' => (string) $row->bucket,
            'first' => (int) $row->first_id,
            'rank' => $rank,
            'total' => (int) $row->total,
            'value' => $value,
        ];
    }

    /**
     * Jawaban dari kuesioner terpilih, dikelompokkan per pertanyaan dan bulan.
     *
     * @param  list<int>|null  $questionIds
     */
    private function answers(?array $questionIds = null): QueryBuilder
    {
        return $this->joinedAnswers($questionIds)
            ->select('answers.survey_question_id as question_id', 'submissions.bucket')
            ->selectRaw('COUNT(*) as total, MIN(answers.id) as first_id')
            ->groupBy('answers.survey_question_id', 'submissions.bucket');
    }

    /**
     * @param  list<int>|null  $questionIds
     */
    private function joinedAnswers(?array $questionIds = null): QueryBuilder
    {
        return DB::table('survey_answers as answers')
            ->joinSub($this->submissionBuckets(), 'submissions', 'submissions.id', '=', 'answers.survey_submission_id')
            ->when($questionIds !== null, fn (QueryBuilder $query): QueryBuilder => $query->whereIntegerInRaw('answers.survey_question_id', $questionIds));
    }

    /**
     * @return Builder<SurveySubmission>
     */
    private function submissionBuckets(): Builder
    {
        $bucket = match (true) {
            ! $this->monthly => "''",
            $this->submissions->getConnection()->getDriverName() === 'sqlite' => "COALESCE(strftime('%Y-%m', ".self::EVENT_DATE_SQL."), '')",
            default => 'COALESCE(DATE_FORMAT('.self::EVENT_DATE_SQL.", '%Y-%m'), '')",
        };

        return $this->submissions->clone()->select('survey_submissions.id')->selectRaw("{$bucket} as bucket");
    }
}
