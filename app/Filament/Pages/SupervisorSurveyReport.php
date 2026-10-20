<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAnswer;
use App\Models\SurveySubmission;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class SupervisorSurveyReport extends Page
{
    protected string $view = 'filament.pages.supervisor-survey-report';

    protected static ?string $title = 'Hasil Kuesioner Pengawas';

    protected static ?string $navigationLabel = 'Pengawas';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 2;

    public string $mode = 'all';

    public string $levelId = 'all';

    public string $programId = 'all';

    public string $period = '12m';

    public ?string $startDate = null;

    public ?string $endDate = null;

    public array $levelOptions = [];

    public array $programOptions = [];

    public array $trendLabels = [];

    public array $trendValues = [];

    public array $sectionLabels = [];

    public array $sectionAnswerCounts = [];

    public array $sectionScoreLabels = [];

    public array $sectionScoreValues = [];

    public array $sections = [];

    public int $responseCount = 0;

    public int $programCount = 0;

    public int $answerCount = 0;

    public float $averageCompletion = 0;

    public function mount(): void
    {
        $mode = (string) request()->query('mode', 'all');
        $this->mode = in_array($mode, ['all', 'online', 'ujian_daerah'], true) ? $mode : 'all';

        $levelId = (string) request()->query('level', 'all');
        $this->levelId = $levelId === 'all' || QuestionnaireLevel::query()->whereKey($levelId)->exists() ? $levelId : 'all';

        $period = (string) request()->query('period', '12m');
        $this->period = in_array($period, ['7d', '30d', '90d', '12m', 'last_month', 'this_year', 'all', 'custom'], true) ? $period : '12m';

        $this->startDate = $this->validatedDate(request()->query('start_date'));
        $this->endDate = $this->validatedDate(request()->query('end_date'));
        if ($this->startDate && $this->endDate && $this->startDate > $this->endDate) {
            [$this->startDate, $this->endDate] = [$this->endDate, $this->startDate];
        }
        if ($this->startDate || $this->endDate) {
            $this->period = 'custom';
        }

        $programId = (string) request()->query('program', 'all');
        $this->programId = $programId === 'all' || AssessmentSession::query()->whereKey($programId)->exists() ? $programId : 'all';

        $this->levelOptions = QuestionnaireLevel::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->map(fn ($name): string => (string) $name)
            ->all();

        $this->refreshReport();
    }

    private function submissionQuery(bool $includeDateFilter = true): Builder
    {
        $query = SurveySubmission::query()
            ->where('respondent_type', 'pengawas')
            ->whereIn('status', ['submitted', 'completed'])
            ->whereNull('voided_at');

        if ($this->mode !== 'all') {
            $query->whereHas('assessmentSession', fn (Builder $session) => $session->where('delivery_mode', $this->mode));
        }

        if ($this->levelId !== 'all') {
            $query->whereHas('assessmentSession', fn (Builder $session) => $session->where('questionnaire_level_id', (int) $this->levelId));
        }

        if ($this->programId !== 'all') {
            $query->where('assessment_session_id', (int) $this->programId);
        }

        if ($includeDateFilter) {
            $this->applyDateFilter($query);
        }

        return $query;
    }

    public function refreshReport(): void
    {
        $this->programOptions = AssessmentSession::query()
            ->when($this->mode !== 'all', fn (Builder $query) => $query->where('delivery_mode', $this->mode))
            ->when($this->levelId !== 'all', fn (Builder $query) => $query->where('questionnaire_level_id', (int) $this->levelId))
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->pluck('name', 'id')
            ->map(fn ($name): string => (string) $name)
            ->all();

        if ($this->programId !== 'all' && ! array_key_exists((int) $this->programId, $this->programOptions)) {
            $this->programId = 'all';
        }

        $base = $this->submissionQuery();
        $this->responseCount = (clone $base)->count();
        $this->programCount = (int) (clone $base)->whereNotNull('assessment_session_id')->distinct()->count('assessment_session_id');
        $this->averageCompletion = round((float) ((clone $base)->avg('completion_percentage') ?? 0), 1);

        $answersQuery = SurveyAnswer::query()
            ->with(['question.section', 'question.options', 'options'])
            ->whereHas('submission', function (Builder $query): void {
                $query->where('respondent_type', 'pengawas')
                    ->whereIn('status', ['submitted', 'completed'])
                    ->whereNull('voided_at');

                if ($this->mode !== 'all') {
                    $query->whereHas('assessmentSession', fn (Builder $session) => $session->where('delivery_mode', $this->mode));
                }
                if ($this->levelId !== 'all') {
                    $query->whereHas('assessmentSession', fn (Builder $session) => $session->where('questionnaire_level_id', (int) $this->levelId));
                }
                if ($this->programId !== 'all') {
                    $query->where('assessment_session_id', (int) $this->programId);
                }
                $this->applyDateFilter($query);
            });

        $answers = $answersQuery->get();
        $this->answerCount = $answers->count();
        $sectionStats = [];

        foreach ($answers as $answer) {
            $question = $answer->question;
            if (! $question) {
                continue;
            }

            $sectionId = $question->section?->id ?? 0;
            $sectionTitle = trim((string) ($question->section?->title ?? '')) ?: 'Tanpa bagian';
            $sectionKey = (string) $sectionId;
            $questionId = (string) $question->id;

            if (! isset($sectionStats[$sectionKey])) {
                $sectionStats[$sectionKey] = [
                    'title' => $sectionTitle,
                    'answer_count' => 0,
                    'scores' => [],
                    'questions' => [],
                ];
            }

            $sectionStats[$sectionKey]['answer_count']++;
            if (! isset($sectionStats[$sectionKey]['questions'][$questionId])) {
                $sectionStats[$sectionKey]['questions'][$questionId] = [
                    'label' => trim(strip_tags((string) $question->label)) ?: 'Pertanyaan',
                    'type' => $this->typeLabel((string) $question->type),
                    'answer_count' => 0,
                    'scores' => [],
                ];
            }
            $sectionStats[$sectionKey]['questions'][$questionId]['answer_count']++;

            if (in_array($question->type, ['linear_scale', 'rating', 'number'], true)) {
                $score = $answer->value_number;
                if ($score === null && is_numeric($answer->value_text)) {
                    $score = (float) $answer->value_text;
                }
                if ($score !== null && is_numeric($score)) {
                    $score = (float) $score;
                    $sectionStats[$sectionKey]['scores'][] = $score;
                    $sectionStats[$sectionKey]['questions'][$questionId]['scores'][] = $score;
                }
            }
        }

        uasort($sectionStats, fn (array $a, array $b): int => strcmp($a['title'], $b['title']));
        $this->sections = [];
        $this->sectionLabels = [];
        $this->sectionAnswerCounts = [];
        $this->sectionScoreLabels = [];
        $this->sectionScoreValues = [];

        foreach ($sectionStats as $section) {
            $this->sectionLabels[] = $section['title'];
            $this->sectionAnswerCounts[] = (int) $section['answer_count'];
            $sectionScores = $section['scores'];
            if ($sectionScores !== []) {
                $this->sectionScoreLabels[] = $section['title'];
                $this->sectionScoreValues[] = round(array_sum($sectionScores) / count($sectionScores), 2);
            }

            $questions = [];
            foreach ($section['questions'] as $question) {
                $scores = $question['scores'];
                $questions[] = [
                    'label' => $question['label'],
                    'type' => $question['type'],
                    'answer_count' => (int) $question['answer_count'],
                    'average_score' => $scores === [] ? null : round(array_sum($scores) / count($scores), 2),
                ];
            }

            $this->sections[] = [
                'title' => $section['title'],
                'answer_count' => (int) $section['answer_count'],
                'average_score' => $sectionScores === [] ? null : round(array_sum($sectionScores) / count($sectionScores), 2),
                'questions' => $questions,
            ];
        }

        $range = $this->dateRange();
        $effectiveStart = $range[0];
        $effectiveEnd = $range[1] ?? now();
        $dailyTrend = $effectiveStart && $effectiveStart->diffInDays($effectiveEnd) <= 90;
        if (! $range[0] && in_array($this->period, ['7d', '30d', '90d'], true)) {
            $dailyTrend = true;
        }
        $format = $dailyTrend ? '%Y-%m-%d' : '%Y-%m';
        $trendRows = (clone $base)
            ->whereNotNull('submitted_at')
            ->selectRaw('DATE_FORMAT(submitted_at, ?) as bucket, COUNT(*) as total', [$format])
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get();

        $this->trendLabels = [];
        $this->trendValues = [];
        foreach ($trendRows as $row) {
            try {
                $date = $dailyTrend
                    ? Carbon::createFromFormat('Y-m-d', (string) $row->bucket)
                    : Carbon::createFromFormat('Y-m', (string) $row->bucket);
                $this->trendLabels[] = $dailyTrend
                    ? $date->translatedFormat('d M Y')
                    : $date->translatedFormat('M Y');
            } catch (\Throwable) {
                $this->trendLabels[] = (string) $row->bucket;
            }
            $this->trendValues[] = (int) $row->total;
        }
    }

    private function validatedDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function dateRange(): array
    {
        if ($this->startDate || $this->endDate) {
            return [
                $this->startDate ? Carbon::parse($this->startDate)->startOfDay() : null,
                $this->endDate ? Carbon::parse($this->endDate)->endOfDay() : null,
            ];
        }

        $now = now();
        $from = match ($this->period) {
            '7d' => $now->copy()->subDays(6)->startOfDay(),
            '30d' => $now->copy()->subDays(29)->startOfDay(),
            '90d' => $now->copy()->subDays(89)->startOfDay(),
            '12m' => $now->copy()->subMonths(12)->startOfDay(),
            'last_month' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
            'this_year' => $now->copy()->startOfYear(),
            default => null,
        };
        $to = match ($this->period) {
            'last_month' => $now->copy()->subMonthNoOverflow()->endOfMonth(),
            default => null,
        };

        return [$from, $to];
    }

    private function applyDateFilter(Builder $query): void
    {
        [$from, $to] = $this->dateRange();
        if ($from) {
            $query->where('submitted_at', '>=', $from);
        }
        if ($to) {
            $query->where('submitted_at', '<=', $to);
        }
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

    public function getModeLabel(): string
    {
        return match ($this->mode) {
            'online' => 'Online',
            'ujian_daerah' => 'Ujian Daerah (Onsite)',
            default => 'Semua mode',
        };
    }

    public function getLevelLabel(): string
    {
        return $this->levelId === 'all' ? 'Semua level' : (string) ($this->levelOptions[$this->levelId] ?? 'Level terpilih');
    }

    public function getPeriodLabel(): string
    {
        if ($this->startDate || $this->endDate) {
            return ($this->startDate ? Carbon::parse($this->startDate)->translatedFormat('d M Y') : 'Awal data')
                .' – '.($this->endDate ? Carbon::parse($this->endDate)->translatedFormat('d M Y') : 'Sekarang');
        }

        return match ($this->period) {
            '7d' => '7 hari terakhir',
            '30d' => '30 hari terakhir',
            '90d' => '90 hari terakhir',
            'last_month' => 'Bulan lalu',
            'this_year' => 'Tahun ini',
            'all' => 'Semua periode',
            'custom' => 'Rentang khusus',
            default => '12 bulan terakhir',
        };
    }
}
