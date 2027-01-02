<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\BuildsSurveyReport;
use App\Filament\Pages\Concerns\RefreshesReportData;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyClusterScheme;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\LevelOneClusterCatalog;
use App\Support\ReportCache;
use App\Support\RespondentType;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;

/**
 * Hasil kuesioner semua level dan jenis responden. Nilai antar level tidak pernah digabung karena
 * kluster, pertanyaan, dan skalanya berbeda; level dan pengisi dipilih lewat tab.
 */
class QuestionnaireReport extends Page
{
    use BuildsSurveyReport;
    use RefreshesReportData;

    public const array AUDIENCE_ICONS = [
        RespondentType::PESERTA => 'heroicon-o-user-group',
        RespondentType::PENGAWAS => 'heroicon-o-eye',
        RespondentType::PELAKSANA => 'heroicon-o-building-office',
        RespondentType::ASESOR => 'heroicon-o-academic-cap',
        RespondentType::TIM_LAYANAN => 'heroicon-o-lifebuoy',
    ];

    protected string $view = 'filament.pages.survey-report-dashboard';

    protected static ?string $slug = 'hasil-kuesioner';

    protected static ?string $title = 'Hasil Kuesioner';

    protected static ?string $navigationLabel = 'Hasil Kuesioner';

    protected static string|\UnitEnum|null $navigationGroup = 'Ringkasan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = 1;

    /** Dikunci agar level di luar hak akses tidak dapat dipilih dari browser. */
    #[Locked]
    public string $reportLevel = '';

    #[Locked]
    public string $reportAudience = '';

    /**
     * Tab laporan yang boleh dibuka pengguna: kuesioner => pengisi => jumlah respons. Tab berasal dari
     * Kluster Pertanyaan yang aktif, ditambah level/pengisi yang sudah punya respons.
     *
     * @return array<string, array{label: string, audiences: array<string, int>}>
     */
    public static function reportTabs(): array
    {
        $user = auth()->user();
        if ($user === null) {
            return [];
        }

        $levels = self::reportLevels($user);
        $schemes = SurveyClusterScheme::query()->active()->get(['audience', 'questionnaire_level_id']);
        $responseCounts = ReportCache::remember('jumlah-respons', [], self::responseCounts(...));
        $tabs = [];

        foreach ($levels as $level) {
            $audiences = [];
            foreach (RespondentType::values() as $audience) {
                $responses = $responseCounts[$level->code][$audience] ?? 0;
                $hasClusters = $schemes->contains(fn (SurveyClusterScheme $scheme): bool => $scheme->audience === $audience
                    && ($scheme->questionnaire_level_id === $level->id || ($scheme->questionnaire_level_id === null && $level->is_active)));

                if ($responses > 0 || $hasClusters) {
                    $audiences[$audience] = $responses;
                }
            }

            if ($audiences !== []) {
                $tabs[$level->code] = ['label' => $level->shortName(), 'audiences' => $audiences];
            }
        }

        return $tabs;
    }

    /**
     * Jumlah respons per level dan pengisi. Data tanpa level dihitung sebagai Level 1, sama seperti laporannya.
     *
     * @return array<string, array<string, int>>
     */
    private static function responseCounts(): array
    {
        $counts = [];
        $rows = SurveySubmission::query()
            ->leftJoin('assessment_sessions', 'assessment_sessions.id', '=', 'survey_submissions.assessment_session_id')
            ->leftJoin('questionnaire_levels', 'questionnaire_levels.id', '=', 'assessment_sessions.questionnaire_level_id')
            ->whereIn('survey_submissions.status', ['submitted', 'completed'])
            ->whereNull('survey_submissions.voided_at')
            ->groupBy('questionnaire_levels.code', 'survey_submissions.respondent_type')
            ->selectRaw('questionnaire_levels.code as level_code, survey_submissions.respondent_type as audience, COUNT(*) as responses')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            $levelCode = $row->level_code ?? LevelOneClusterCatalog::LEVEL_CODE;
            $counts[$levelCode][$row->audience] = ($counts[$levelCode][$row->audience] ?? 0) + (int) $row->responses;
        }

        return $counts;
    }

    /**
     * Pengguna berlingkup level hanya membuka laporan level yang diizinkan (tanpa daftar level = semua).
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();
        if ($user === null) {
            return false;
        }

        // Dipanggil menu di setiap halaman admin. Jumlah respons baru dihitung bila tidak ada tab dari kluster aktif.
        $levels = self::reportLevels($user);
        $hasClusterTab = SurveyClusterScheme::query()->active()->whereIn('audience', RespondentType::values())
            ->where(fn (Builder $scheme): Builder => $scheme
                ->whereIn('questionnaire_level_id', $levels->modelKeys())
                ->when($levels->contains('is_active', true), fn (Builder $general): Builder => $general->orWhereNull('questionnaire_level_id')))
            ->exists();

        return $hasClusterTab || self::reportTabs() !== [];
    }

    /**
     * @return Collection<int, QuestionnaireLevel>
     */
    private static function reportLevels(User $user): Collection
    {
        $allowedLevelIds = $user->isLevelScopedOperator() ? $user->allowedQuestionnaireLevelIds() : [];

        return QuestionnaireLevel::query()
            ->when($allowedLevelIds !== [], fn ($query) => $query->whereKey($allowedLevelIds))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function mount(): void
    {
        $this->selectTab(request()->query('kuesioner'), request()->query('pengisi'));
        $this->mountReportFilters();
    }

    /**
     * Pilihan yang tidak ada atau di luar hak akses diganti tab pertama yang sudah punya respons.
     */
    private function selectTab(mixed $requestedLevel, mixed $requestedAudience): void
    {
        $tabs = self::reportTabs();
        $candidates = [];
        foreach ($tabs as $levelCode => $tab) {
            foreach ($tab['audiences'] as $audience => $responses) {
                $candidates[] = ['level' => $levelCode, 'audience' => $audience, 'responses' => $responses];
            }
        }

        $selected = collect($candidates)
            ->sortBy(fn (array $candidate, int $position): array => [
                $candidate['level'] === $requestedLevel ? 0 : 1,
                $candidate['audience'] === $requestedAudience ? 0 : 1,
                $candidate['responses'] > 0 ? 0 : 1,
                $position,
            ])
            ->first();

        abort_if($selected === null, 403);

        $this->reportLevel = $selected['level'];
        $this->reportAudience = $selected['audience'];
    }

    /**
     * Alamat tab laporan. Periode ikut terbawa agar hasil antar pengisi mudah dibandingkan.
     */
    public function tabUrl(string $levelCode, string $audience, bool $keepPeriod = true): string
    {
        $period = match (true) {
            ! $keepPeriod || $this->period === 'all' => [],
            $this->period === 'custom' => ['start_date' => $this->startDate, 'end_date' => $this->endDate],
            $this->period === 'quarter' => ['period' => 'quarter', 'year' => $this->year, 'quarter' => $this->quarter],
            $this->period === 'year' => ['period' => 'year', 'year' => $this->year],
            default => ['period' => $this->period],
        };

        return static::getUrl(array_filter(['kuesioner' => $levelCode, 'pengisi' => $audience, ...$period]));
    }

    public function getTitle(): string|Htmlable
    {
        return 'Hasil Kuesioner '.RespondentType::label($this->reportAudience).' · '.$this->reportLevelShortName;
    }

    protected function audience(): string
    {
        return $this->reportAudience;
    }

    protected function reportLevelCode(): string
    {
        return $this->reportLevel;
    }
}
