<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SurveyFormVersion;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Google Form cadangan untuk dipakai saat aplikasi tidak bisa dibuka. Isinya dibuat dari template, dan
 * responden hanya mengenalkan diri dengan NIK/NIP/email serta tanggal ujian karena data lainnya sudah ada di sini.
 *
 * Judul tiap pertanyaan bernomor agar kolom spreadsheet-nya selalu bisa dikenali kembali saat diimport.
 */
final class BackupGoogleForm
{
    public const IDENTITY = 'NIK, NIP, atau email akun PPSDM';

    public const EXAM_DATE = 'Tanggal ujian';

    public const ORGANIZER = 'Nama pelaksana uji kompetensi';

    public const HAS_ISSUE = 'Apakah ada kendala selama ujian?';

    public const ISSUE_DETAIL = 'Ceritakan kendalanya';

    public const ISSUE_HANDLER = 'Siapa yang menangani kendalanya?';

    /** Google Form tidak bisa menerima file tanpa login, jadi pertanyaan file tidak ikut. */
    private const UNSUPPORTED_TYPES = ['file'];

    /**
     * Kode di judul kolom identitas menunjukkan versi template mana yang dijawab.
     */
    public static function identityTitle(SurveyFormVersion $version): string
    {
        return self::IDENTITY.' [KUK-'.$version->id.']';
    }

    /**
     * @param  list<string>  $headers
     */
    public static function versionIdFrom(array $headers): ?int
    {
        foreach ($headers as $header) {
            if (Str::startsWith($header, self::IDENTITY) && preg_match('/\[KUK-(\d+)\]/', $header, $match) === 1) {
                return (int) $match[1];
            }
        }

        return null;
    }

    /**
     * Pertanyaan bernomor sesuai urutan tampil.
     *
     * @return Collection<int, SurveyQuestion> nomor => pertanyaan
     */
    public static function questions(SurveyFormVersion $version): Collection
    {
        $version->loadMissing('sections.questions.options');

        return $version->sections->sortBy('sort_order')
            ->flatMap(fn (SurveySection $section): Collection => self::sectionQuestions($section))
            ->values()
            ->mapWithKeys(fn (SurveyQuestion $question, int $index): array => [$index + 1 => $question]);
    }

    public static function questionTitle(int $number, SurveyQuestion $question): string
    {
        return $number.'. '.self::plain((string) $question->label);
    }

    public static function noteTitle(int $number): string
    {
        return $number.'. Catatan';
    }

    public static function gridTitle(int $number, SurveyQuestion $question, string $row): string
    {
        return self::questionTitle($number, $question).' ['.$row.']';
    }

    /**
     * @return list<string>
     */
    public static function gridLabels(SurveyQuestion $question, string $key): array
    {
        return self::uniqueTexts(array_map(
            static fn (mixed $item): string => (string) (is_array($item) ? ($item['label'] ?? '') : $item),
            (array) ($question->config[$key] ?? []),
        ));
    }

    /**
     * @return list<string>
     */
    public static function optionLabels(SurveyQuestion $question): array
    {
        return self::uniqueTexts($question->options->where('is_active', true)->sortBy('sort_order')->pluck('label')->all());
    }

    public static function plain(string $text): string
    {
        return Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Skrip Google Apps Script yang membuat Google Form beserta spreadsheet jawabannya.
     */
    public static function script(SurveyFormVersion $version): string
    {
        return str_replace(
            '__FORM__',
            json_encode(self::definition($version), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
            (string) file_get_contents(resource_path('google-form/backup-form.gs')),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function definition(SurveyFormVersion $version): array
    {
        $version->loadMissing('form');
        $numbered = self::questions($version);
        $numberById = $numbered->mapWithKeys(fn (SurveyQuestion $question, int $number): array => [$question->id => $number]);
        $conditions = ConditionalQuestion::conditions($numbered->values());
        $sections = $version->sections->sortBy('sort_order')
            ->map(fn (SurveySection $section): array => ['model' => $section, 'questions' => self::sectionQuestions($section)])
            ->filter(fn (array $section): bool => $section['questions']->isNotEmpty())
            ->values();
        $branches = self::branches($sections, $conditions, $numbered);

        return [
            'title' => self::plain((string) $version->form->name),
            'description' => trim(self::plain((string) $version->form->description)."\n\nIsi formulir ini hanya jika kuesioner di aplikasi sedang tidak bisa dibuka."),
            'identity' => [
                self::field(self::identityTitle($version), 'text', true, 'Tulis salah satu saja. Nama, instansi, dan data lain tidak perlu diisi karena sudah ada di PPSDM.'),
                self::field(self::EXAM_DATE, 'date', true),
                self::field(self::ORGANIZER, 'text', $version->form->audience !== RespondentType::PESERTA, $version->form->audience === RespondentType::PESERTA
                    ? 'Isi hanya bila Anda mengikuti lebih dari satu ujian pada tanggal itu.'
                    : 'Tulis nama lembaga pelaksana seperti di jadwal PPSDM.'),
            ],
            'sections' => $sections->map(fn (array $section, int $index): array => [
                'title' => self::plain((string) $section['model']->title) ?: 'Pertanyaan',
                'description' => self::plain((string) $section['model']->description),
                'branch' => $branches[$index] ?? null,
                'questions' => $section['questions']
                    ->flatMap(fn (SurveyQuestion $question): array => self::questionFields(
                        $numberById[$question->id],
                        $question,
                        isset($branches[$index]) ? null : ($conditions[$question->id] ?? null),
                        $numberById,
                    ))->all(),
            ])->all(),
            'issue' => [
                'title' => self::HAS_ISSUE,
                'details' => [
                    self::field(self::ISSUE_DETAIL, 'textarea', true),
                    self::field(self::ISSUE_HANDLER, 'text', false, 'Kosongkan kalau belum ditangani atau tidak tahu namanya.'),
                ],
            ],
        ];
    }

    /**
     * Google Form hanya bisa bercabang per bagian. Bagian yang seluruh pertanyaannya bersyarat sama dan
     * pertanyaan acuannya ada tepat di bagian sebelumnya dibuka lewat cabang; sisanya diberi petunjuk.
     *
     * @param  Collection<int, array{model: SurveySection, questions: Collection<int, SurveyQuestion>}>  $sections
     * @param  array<int, array{question_id: int, option_id: int, option_label: string}>  $conditions
     * @param  Collection<int, SurveyQuestion>  $numbered
     * @return array<int, array{key: string, answer: string, options: list<string>}>
     */
    private static function branches(Collection $sections, array $conditions, Collection $numbered): array
    {
        $branches = [];
        foreach ($sections as $index => $section) {
            $shared = $section['questions']->map(fn (SurveyQuestion $question): ?string => isset($conditions[$question->id])
                ? $conditions[$question->id]['question_id'].'|'.$conditions[$question->id]['option_label']
                : null)->unique();
            $condition = $conditions[$section['questions']->first()->id] ?? null;
            if ($shared->count() !== 1 || $condition === null || $index === 0 || isset($branches[$index - 1])) {
                continue;
            }

            $source = $sections[$index - 1]['questions']->firstWhere('id', $condition['question_id']);
            if ($source === null || isset($conditions[$source->id]) || ! $source->is_required || $source->type !== 'radio'
                || OtherChoiceAnswer::isEnabled($source->type, (array) $source->config)) {
                continue;
            }

            $branches[$index] = [
                'key' => 'q'.$numbered->search(fn (SurveyQuestion $question): bool => $question->id === $source->id),
                'answer' => self::plain($condition['option_label']),
                'options' => self::optionLabels($source),
            ];
        }

        return $branches;
    }

    /**
     * @param  array{question_id: int, option_id: int, option_label: string}|null  $condition
     * @param  Collection<int, int>  $numberById
     * @return list<array<string, mixed>>
     */
    private static function questionFields(int $number, SurveyQuestion $question, ?array $condition, Collection $numberById): array
    {
        $config = (array) ($question->config ?? []);
        $help = self::plain((string) $question->help_text);
        $help = trim($help.' '.AnswerRule::hint((string) $question->type, $config));
        if ($condition !== null) {
            $help = trim("Isi hanya bila jawaban nomor {$numberById[$condition['question_id']]} adalah \"".self::plain($condition['option_label'])."\". {$help}");
        }

        $field = self::field(self::questionTitle($number, $question), 'text', $question->is_required && $condition === null, $help);
        $other = OtherChoiceAnswer::isEnabled((string) $question->type, $config);
        $options = self::optionLabels($question);
        $min = (int) ($config['scale_min'] ?? 1);
        $max = (int) ($question->type === 'rating' ? ($config['rating_max'] ?? 5) : ($config['scale_max'] ?? 5));
        if ($question->type === 'rating') {
            $min = 1;
        }

        $field = [...$field, ...match (true) {
            in_array($question->type, ['radio', 'select', 'checkbox'], true) && $options !== [] => [
                'type' => $question->type === 'select' && $other ? 'radio' : $question->type, 'options' => $options, 'other' => $other,
            ],
            in_array($question->type, ['linear_scale', 'rating'], true) => in_array($min, [0, 1], true) && $max >= 3 && $max <= 10
                ? ['type' => 'scale', 'min' => $min, 'max' => $max, 'minLabel' => self::plain((string) ($config['min_label'] ?? '')), 'maxLabel' => self::plain((string) ($config['max_label'] ?? ''))]
                : ['type' => 'radio', 'options' => array_map(strval(...), range($min, $max)), 'other' => false],
            in_array($question->type, ['multiple_grid', 'checkbox_grid'], true) => [
                'type' => $question->type === 'multiple_grid' ? 'grid' : 'checkbox_grid',
                'rows' => self::gridLabels($question, 'grid_rows'), 'columns' => self::gridLabels($question, 'grid_columns'),
            ],
            in_array($question->type, ['textarea', 'number', 'date', 'time'], true) => ['type' => $question->type],
            default => [],
        }, 'key' => 'q'.$number];

        $trigger = ChoiceNote::triggerOption($question);

        return $trigger === null ? [$field] : [
            $field,
            self::field(self::noteTitle($number), 'text', false, "Isi bila jawaban nomor {$number} \"".self::plain((string) $trigger->label).'".'.(filled($config[ChoiceNote::CONFIG_LABEL] ?? null) ? ' '.ChoiceNote::label($config) : '')),
        ];
    }

    /**
     * @return array{key: string, title: string, type: string, required: bool, help: string}
     */
    private static function field(string $title, string $type, bool $required, string $help = ''): array
    {
        return ['key' => $title, 'title' => $title, 'type' => $type, 'required' => $required, 'help' => $help];
    }

    /**
     * @return Collection<int, SurveyQuestion>
     */
    private static function sectionQuestions(SurveySection $section): Collection
    {
        return $section->questions->where('is_active', true)
            ->reject(fn (SurveyQuestion $question): bool => in_array($question->type, self::UNSUPPORTED_TYPES, true))
            ->sortBy('sort_order')->values();
    }

    /**
     * @param  array<int, mixed>  $texts
     * @return list<string>
     */
    private static function uniqueTexts(array $texts): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $text): string => self::plain((string) $text), $texts),
            static fn (string $text): bool => $text !== '',
        )));
    }
}
