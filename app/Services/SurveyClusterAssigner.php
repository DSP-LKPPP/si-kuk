<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\QuestionnaireLevel;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Models\SurveyFormActivityLog;
use App\Models\SurveyQuestion;
use App\Support\LevelOneClusterCatalog;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\QuestionLabelMatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Menghubungkan pertanyaan template ke kluster. Saran kluster diambil dari pertanyaan yang
 * sudah pernah dikelompokkan pada skema yang sama (dipelajari dari pilihan pengelola), lalu
 * dari katalog butir rujukan skema (mis. katalog bawaan Level 1).
 */
class SurveyClusterAssigner
{
    private const GRID_TYPES = ['multiple_grid', 'checkbox_grid'];

    /** @var array<int, list<array{label: string, cluster_id: int, config: array<string, mixed>}>> */
    private array $candidateCache = [];

    /**
     * Membuat skema kluster bawaan Level 1 dan Non Level 1 bila belum ada. Skema yang sudah ada tidak
     * diubah. Skema Non Level 1 hanya dibuat bila level Non Level 1 sudah ada di master level.
     */
    public function installDefaultSchemes(): int
    {
        $levelIds = QuestionnaireLevel::query()
            ->whereIn('code', [LevelOneClusterCatalog::LEVEL_CODE, NonLevelOneClusterCatalog::LEVEL_CODE])
            ->pluck('id', 'code');
        $definitions = [
            ...array_map(fn (array $definition): array => [...$definition, 'level_code' => LevelOneClusterCatalog::LEVEL_CODE], LevelOneClusterCatalog::schemes()),
            ...array_map(fn (array $definition): array => [...$definition, 'level_code' => NonLevelOneClusterCatalog::LEVEL_CODE], NonLevelOneClusterCatalog::schemes()),
        ];
        $created = 0;

        foreach ($definitions as $definition) {
            $levelId = $levelIds[$definition['level_code']] ?? null;
            if ($definition['level_code'] === NonLevelOneClusterCatalog::LEVEL_CODE && $levelId === null) {
                continue;
            }

            $scheme = SurveyClusterScheme::query()->firstOrCreate(['code' => $definition['code']], [
                'name' => $definition['name'],
                'audience' => $definition['audience'],
                'questionnaire_level_id' => $levelId,
                'scale_max' => $definition['scale_max'],
                'numbering' => $definition['numbering'],
                'description' => $definition['description'],
                'settings' => $definition['settings'],
                'is_active' => true,
            ]);

            if ($scheme->wasRecentlyCreated) {
                $created++;
            }

            $sortOrder = 0;
            foreach ($definition['clusters'] as $code => $name) {
                $sortOrder++;
                $scheme->clusters()->firstOrCreate(['code' => $code], ['name' => $name, 'sort_order' => $sortOrder]);
            }
        }

        $this->candidateCache = [];

        return $created;
    }

    /**
     * Skema yang cocok untuk template: sesuai jenis responden dan level Data Pelaksana Ujian yang
     * terhubung (atau Level 1 untuk template master), lalu skema tanpa level sebagai cadangan.
     */
    public function defaultSchemeFor(SurveyForm $form): ?SurveyClusterScheme
    {
        $levelId = $form->assessmentSession?->questionnaire_level_id
            ?? $form->questionnaire_level_id
            ?? QuestionnaireLevel::query()->where('code', LevelOneClusterCatalog::LEVEL_CODE)->value('id');

        $schemes = SurveyClusterScheme::query()->active()->forAudience((string) $form->audience)->orderBy('id')->get();

        return $schemes->firstWhere('questionnaire_level_id', $levelId)
            ?? $schemes->firstWhere('questionnaire_level_id', null);
    }

    /**
     * Saran kluster untuk satu pertanyaan.
     *
     * @param  array<string, mixed>  $config
     * @return array{cluster_id: int, config: array<string, mixed>}|null
     */
    public function suggest(SurveyClusterScheme $scheme, string $label, string $type, array $config = []): ?array
    {
        $candidates = $this->candidates($scheme);
        if ($candidates === [] || self::plainLabel($label) === '') {
            return null;
        }

        $match = QuestionLabelMatcher::match(self::plainLabel($label), $candidates);
        if ($match !== null) {
            return ['cluster_id' => $match['cluster_id'], 'config' => $match['config']];
        }

        if (! in_array($type, self::GRID_TYPES, true)) {
            return null;
        }

        // Kisi: tiap baris dicocokkan sebagai "{pertanyaan} [{baris}]" seperti judul kolom Google Form.
        foreach (self::gridRowLabels($config) as $rowIndex => $rowLabel) {
            $rowMatch = QuestionLabelMatcher::match(self::plainLabel($label).' ['.$rowLabel.']', $candidates);
            if ($rowMatch === null) {
                continue;
            }

            $rowConfig = $rowMatch['config'];
            if (filled($rowConfig[SurveyCluster::CONFIG_ITEM] ?? null)) {
                $rowConfig[SurveyCluster::CONFIG_ITEM] = self::offsetItemCode((string) $rowConfig[SurveyCluster::CONFIG_ITEM], -$rowIndex);
            }
            if (isset($rowConfig[SurveyCluster::CONFIG_ORDER])) {
                $rowConfig[SurveyCluster::CONFIG_ORDER] = (int) $rowConfig[SurveyCluster::CONFIG_ORDER] - $rowIndex;
            }

            return ['cluster_id' => $rowMatch['cluster_id'], 'config' => $rowConfig];
        }

        return null;
    }

    /**
     * Mengelompokkan pertanyaan semua versi template yang belum berkluster (atau semuanya bila
     * $overwrite). Skema template diisi otomatis bila belum ada dan ada pertanyaan yang cocok.
     */
    public function assignForm(SurveyForm $form, bool $overwrite = false): int
    {
        $scheme = $form->clusterScheme ?? $this->defaultSchemeFor($form);
        if (! $scheme) {
            return 0;
        }

        $questions = SurveyQuestion::query()
            ->whereHas('section.formVersion', fn ($query) => $query->where('survey_form_id', $form->id))
            ->when(! $overwrite, fn ($query) => $query->whereNull('survey_cluster_id'))
            ->orderBy('id')
            ->get();

        $assigned = 0;

        SurveyFormActivityLog::withoutRecording(function () use ($questions, $scheme, &$assigned): void {
            foreach ($questions as $question) {
                $config = is_array($question->config) ? $question->config : [];
                $suggestion = $this->suggest($scheme, (string) $question->label, (string) $question->type, $config);
                if ($suggestion === null) {
                    continue;
                }

                $question->forceFill([
                    'survey_cluster_id' => $suggestion['cluster_id'],
                    'config' => self::withClusterConfig($config, $suggestion['config']),
                ])->saveQuietly();
                $assigned++;
            }
        });

        if (! $form->survey_cluster_scheme_id && $assigned > 0) {
            $form->forceFill(['survey_cluster_scheme_id' => $scheme->id])->saveQuietly();
        }

        $this->candidateCache = [];

        return $assigned;
    }

    /**
     * @return array{forms: int, questions: int}
     */
    public function assignAll(bool $overwrite = false): array
    {
        $forms = 0;
        $questions = 0;

        SurveyForm::query()->with(['assessmentSession', 'clusterScheme'])->orderBy('id')->each(function (SurveyForm $form) use ($overwrite, &$forms, &$questions): void {
            $assigned = $this->assignForm($form, $overwrite);
            if ($assigned > 0) {
                $forms++;
                $questions += $assigned;
            }
        });

        return ['forms' => $forms, 'questions' => $questions];
    }

    /**
     * Config pertanyaan dengan rincian kluster baru (rincian kluster lama dibuang).
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $clusterConfig
     * @return array<string, mixed>
     */
    public static function withClusterConfig(array $config, array $clusterConfig): array
    {
        $clean = self::withoutClusterConfig($config);

        foreach (SurveyCluster::CONFIG_KEYS as $key) {
            $value = $clusterConfig[$key] ?? null;
            if ($value !== null && $value !== '') {
                $clean[$key] = $key === SurveyCluster::CONFIG_ORDER ? (int) $value : $value;
            }
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function withoutClusterConfig(array $config): array
    {
        return array_diff_key($config, array_flip(SurveyCluster::CONFIG_KEYS));
    }

    /**
     * Rincian kluster pada config pertanyaan.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function clusterConfig(array $config): array
    {
        return array_intersect_key($config, array_flip(SurveyCluster::CONFIG_KEYS));
    }

    /**
     * Label baris kisi dari config (grid_rows berupa teks/objek, atau grid_rows_text per baris).
     *
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    public static function gridRowLabels(array $config): array
    {
        $rows = $config['grid_rows'] ?? null;
        if (! is_array($rows) || $rows === []) {
            $rows = preg_split('/\r?\n|\|/', (string) ($config['grid_rows_text'] ?? '')) ?: [];
        }

        return array_values(array_filter(array_map(
            fn ($row): string => is_array($row) ? trim((string) ($row['label'] ?? '')) : trim((string) $row),
            $rows,
        ), fn (string $row): bool => $row !== ''));
    }

    /**
     * Menggeser angka di akhir kode butir: "E4" + 2 = "E6", "12" + 1 = "13".
     */
    public static function offsetItemCode(string $code, int $offset): string
    {
        if ($offset === 0 || ! preg_match('/^(.*?)(\d+)$/', $code, $matches)) {
            return $code;
        }

        return $matches[1].max(1, (int) $matches[2] + $offset);
    }

    public static function plainLabel(string $label): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($label))));
    }

    /**
     * Kandidat saran: pertanyaan yang sudah berkluster pada skema ini (terbaru lebih dulu), lalu katalog skema.
     *
     * @return list<array{label: string, aliases?: list<string>, cluster_id: int, config: array<string, mixed>}>
     */
    private function candidates(SurveyClusterScheme $scheme): array
    {
        if (isset($this->candidateCache[$scheme->id])) {
            return $this->candidateCache[$scheme->id];
        }

        /** @var Collection<string, SurveyCluster> $clustersByCode */
        $clustersByCode = $scheme->clusters()->get()->keyBy('code');
        $clusterIds = $clustersByCode->pluck('id')->all();

        $learned = SurveyQuestion::query()
            ->whereIn('survey_cluster_id', $clusterIds)
            ->orderByDesc('id')
            ->get(['id', 'label', 'type', 'config', 'survey_cluster_id'])
            ->unique(fn (SurveyQuestion $question): string => Str::lower(self::plainLabel((string) $question->label)))
            ->map(fn (SurveyQuestion $question): array => [
                'label' => self::plainLabel((string) $question->label),
                'cluster_id' => (int) $question->survey_cluster_id,
                'config' => self::clusterConfig(is_array($question->config) ? $question->config : []),
            ])
            ->values()
            ->all();

        $catalog = [];
        foreach ($scheme->catalog() as $item) {
            $cluster = $clustersByCode->get((string) ($item['cluster'] ?? ''));
            if (! $cluster) {
                continue;
            }

            $catalog[] = [
                'label' => (string) $item['label'],
                'aliases' => array_values(array_filter((array) ($item['aliases'] ?? []), 'is_string')),
                'cluster_id' => (int) $cluster->id,
                'config' => array_filter([
                    SurveyCluster::CONFIG_ITEM => filled($item['code'] ?? null) ? (string) $item['code'] : null,
                    SurveyCluster::CONFIG_ORDER => isset($item['order']) ? (int) $item['order'] : null,
                    SurveyCluster::CONFIG_SCORING => $item['scoring'] ?? null,
                    SurveyCluster::CONFIG_EXPECTED => $item['expected'] ?? null,
                    SurveyCluster::CONFIG_LABEL => $item['cluster_label'] ?? null,
                ], fn ($value): bool => $value !== null && $value !== ''),
            ];
        }

        return $this->candidateCache[$scheme->id] = [...$learned, ...$catalog];
    }
}
