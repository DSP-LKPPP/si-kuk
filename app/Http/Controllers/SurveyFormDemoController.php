<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Assessment\TukType;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentSession;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\User;
use App\Services\SurveyFormBuilder;
use App\Services\SurveySubmissionService;
use App\Support\ConditionalQuestion;
use App\Support\OtherChoiceAnswer;
use App\Support\RespondentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mode demo / pratinjau pengisian kuesioner untuk pengelola template.
 * Halaman memakai tampilan yang sama dengan responden, jawaban divalidasi
 * dengan aturan yang sama, tetapi tidak ada data yang disimpan.
 */
class SurveyFormDemoController extends Controller
{
    public const RECAP_SESSION_KEY = 'survey_demo_recap';

    /** Dua jenis TUK yang mewakili ujian di lokasi dan dari tempat masing-masing. */
    private const DELIVERY_MODES = [TukType::SewaktuTerpusat->value, TukType::SewaktuTersebar->value];

    /**
     * Bingkai HP, tablet, dan laptop yang memuat halaman demo di dalamnya.
     */
    public function preview(Request $request, SurveyForm $surveyForm): View
    {
        Gate::authorize('view', $surveyForm);

        $version = $this->resolveVersion($request, $surveyForm);
        $demoInfo = $this->demoInfo($surveyForm, $version, $this->demoProgram($request, $surveyForm));

        return view('survey.demo-preview', [
            'form' => $surveyForm,
            'demoInfo' => $demoInfo,
            'demoUrl' => route('admin.survey-forms.demo', $this->demoQuery($request, $surveyForm, $version)),
            'alternateUrl' => $demoInfo['alternate_mode'] !== null
                ? route('admin.survey-forms.preview', ['surveyForm' => $surveyForm->id, 'version' => $version->id, 'mode' => $demoInfo['alternate_mode']])
                : null,
            'exitUrl' => $this->templateUrl($surveyForm),
        ]);
    }

    /**
     * Halaman pengisian untuk isi editor yang belum disimpan, langsung terbuka di satu pertanyaan.
     * Cakupannya satu pertanyaan itu saja, satu bagiannya, atau seluruh kuesioner dengan identitas contoh.
     */
    public function draft(Request $request): View
    {
        abort_unless(Gate::any(['create', 'viewAny'], SurveyForm::class), 403);

        $payload = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'audience' => ['required', RespondentType::rule()],
            'tuk_types' => ['nullable', 'array'],
            'tuk_types.*' => [Rule::enum(TukType::class)],
            'sections' => ['required', 'json'],
            'question' => ['required', 'integer', 'min:1'],
            'scope' => ['nullable', Rule::in(['question', 'section', 'all'])],
        ]);
        $scope = $payload['scope'] ?? 'question';
        $sections = json_decode($payload['sections'], true);
        abort_unless(is_array($sections) && array_is_list($sections), 422);

        $form = new SurveyForm([
            'name' => $payload['name'] ?? 'Template baru',
            'description' => SurveyFormBuilder::cleanRichText((string) ($payload['description'] ?? '')),
            'audience' => $payload['audience'],
            'tuk_types' => ($payload['tuk_types'] ?? []) ?: null,
        ]);
        $version = SurveyFormBuilder::unsavedVersion($form, $sections);
        $question = $version->sections->flatMap->questions->firstWhere('id', (int) $payload['question']);
        abort_if($question === null, 404);
        if ($scope !== 'all') {
            // Syarat yang soal acuannya di luar cakupan tidak bisa dipenuhi di pratinjau, jadi soalnya selalu tampil.
            $inScope = $scope === 'section'
                ? $version->sections->first(fn (SurveySection $section): bool => $section->questions->contains($question))->questions
                : collect([$question]);
            $inScope
                ->reject(fn (SurveyQuestion $item): bool => $inScope->contains('code', $item->config[ConditionalQuestion::CONFIG_QUESTION] ?? null))
                ->each(function (SurveyQuestion $item): void {
                    $item->config = array_diff_key((array) $item->config, [ConditionalQuestion::CONFIG_QUESTION => true]);
                });
        }

        $sampleUser = (new User)->forceFill(['name' => 'Budi Contoh', 'email' => 'budi@contoh.test', 'institution' => 'Kementerian Contoh']);

        return view('survey.access', [
            'link' => null,
            'program' => $this->demoProgram($request, $form),
            'form' => $form,
            'version' => $version,
            'audience' => $form->audience,
            'user' => $sampleUser,
            'submitUrl' => '#',
            'isDemo' => true,
            'demoExitUrl' => '#',
            'previewQuestionId' => $question->id,
            'previewScope' => $scope,
        ]);
    }

    public function show(Request $request, SurveyForm $surveyForm): View
    {
        Gate::authorize('view', $surveyForm);

        $version = $this->resolveVersion($request, $surveyForm);
        $program = $this->demoProgram($request, $surveyForm);

        return view('survey.access', [
            'link' => null,
            'program' => $program,
            'form' => $surveyForm,
            'version' => $version,
            'audience' => $surveyForm->audience,
            'user' => $request->user(),
            'submitUrl' => route('admin.survey-forms.demo.submit', $this->demoQuery($request, $surveyForm, $version)),
            'isDemo' => true,
            'demoExitUrl' => $this->templateUrl($surveyForm),
            'demoInfo' => $this->demoInfo($surveyForm, $version, $program),
        ]);
    }

    public function submit(Request $request, SurveyForm $surveyForm, SurveySubmissionService $submissionService): RedirectResponse
    {
        Gate::authorize('view', $surveyForm);

        $version = $this->resolveVersion($request, $surveyForm);
        $program = $this->demoProgram($request, $surveyForm);

        ['validated' => $validated, 'questions' => $questions] = $submissionService->validateSubmission(
            $request,
            $program,
            $version,
            $surveyForm->audience,
        );

        $request->session()->flash(self::RECAP_SESSION_KEY, [
            'respondent_name' => $validated['respondent_name'] ?? null,
            'has_issue' => (bool) ($validated['has_issue'] ?? false),
            'issue_description' => $validated['issue_description'] ?? null,
            'answers' => $this->recapAnswers($questions, (array) ($validated['answers'] ?? []), (array) ($validated['answers_other'] ?? []), (array) ($validated['answers_note'] ?? [])),
        ]);

        return redirect()->route('admin.survey-forms.demo.result', $this->demoQuery($request, $surveyForm, $version));
    }

    public function result(Request $request, SurveyForm $surveyForm): View|RedirectResponse
    {
        Gate::authorize('view', $surveyForm);

        $recap = $request->session()->get(self::RECAP_SESSION_KEY);
        $version = $this->resolveVersion($request, $surveyForm);

        if (! is_array($recap)) {
            return redirect()->route('admin.survey-forms.demo', $this->demoQuery($request, $surveyForm, $version));
        }

        return view('survey.demo-result', [
            'form' => $surveyForm,
            'version' => $version,
            'recap' => $recap,
            'retryUrl' => route('admin.survey-forms.demo', $this->demoQuery($request, $surveyForm, $version)),
            'exitUrl' => $this->templateUrl($surveyForm),
        ]);
    }

    /**
     * Versi yang didemokan: versi yang diminta, atau versi terbaru (termasuk draf)
     * agar perubahan bisa dicoba sebelum dipublikasikan.
     */
    private function resolveVersion(Request $request, SurveyForm $surveyForm): SurveyFormVersion
    {
        $query = $surveyForm->versions()->with(['form', 'sections.questions.options']);

        if ($request->filled('version')) {
            return $query->whereKey((int) $request->query('version'))->firstOrFail();
        }

        $version = $query->orderByDesc('version')->first();
        abort_if(! $version, 404, 'Template ini belum memiliki versi pertanyaan.');

        return $version;
    }

    /**
     * Data Pelaksana Ujian yang terhubung dipakai apa adanya (hanya dibaca).
     * Jika belum terhubung, dibuat contoh sementara yang tidak disimpan ke database.
     */
    private function demoProgram(Request $request, SurveyForm $surveyForm): AssessmentSession
    {
        $linkedSession = $surveyForm->assessmentSession()->with(['questionnaireType', 'questionnaireLevel'])->first();
        if ($linkedSession) {
            return $linkedSession;
        }

        $deliveryMode = $this->deliveryMode($request, $surveyForm);

        $program = new AssessmentSession([
            'name' => 'Demo · '.$surveyForm->name,
            'delivery_mode' => $deliveryMode,
            'location' => 'Lokasi TUK (contoh)',
            'status' => 'open',
            'starts_at' => now()->startOfHour(),
            'ends_at' => now()->addDay()->startOfHour(),
            'registered_participants' => 30,
            'metadata' => [
                'proctors' => ['Pengawas Contoh 1', 'Pengawas Contoh 2'],
                'issue_handlers' => TukType::isOnline($deliveryMode) ? ['Tim Helpdesk (contoh)'] : [],
            ],
        ]);

        return $program;
    }

    private function deliveryMode(Request $request, SurveyForm $surveyForm): string
    {
        $modes = self::demoModes($surveyForm);
        $mode = (string) $request->query('mode');

        return in_array($mode, $modes, true) ? $mode : $modes[0];
    }

    /**
     * @return non-empty-list<string>
     */
    private static function demoModes(SurveyForm $surveyForm): array
    {
        $modes = $surveyForm->tuk_types ?? self::DELIVERY_MODES;

        return $surveyForm->audience === 'peserta' ? $modes : [$modes[0]];
    }

    /**
     * @return array{surveyForm: int, version: int, mode?: string}
     */
    private function demoQuery(Request $request, SurveyForm $surveyForm, SurveyFormVersion $version): array
    {
        $query = ['surveyForm' => $surveyForm->id, 'version' => $version->id];

        if (! $surveyForm->assessment_session_id) {
            $query['mode'] = $this->deliveryMode($request, $surveyForm);
        }

        return $query;
    }

    /**
     * @return array{version_label: string, is_draft: bool, uses_sample_program: bool, delivery_mode: string|null, alternate_mode: string|null, alternate_mode_label: string|null, alternate_mode_url: string|null}
     */
    private function demoInfo(SurveyForm $surveyForm, SurveyFormVersion $version, AssessmentSession $program): array
    {
        $usesSampleProgram = ! $program->exists;
        $alternateMode = $usesSampleProgram
            ? collect(self::demoModes($surveyForm))->first(fn (string $mode): bool => TukType::isOnline($mode) !== $program->isOnline())
            : null;

        return [
            'version_label' => 'Versi #'.$version->version.($version->status === 'draft' ? ' (draf)' : ''),
            'is_draft' => $version->status === 'draft',
            'uses_sample_program' => $usesSampleProgram,
            'delivery_mode' => $program->delivery_mode,
            'alternate_mode' => $alternateMode,
            'alternate_mode_label' => $alternateMode !== null ? TukType::labelFor($alternateMode) : null,
            'alternate_mode_url' => $alternateMode !== null
                ? route('admin.survey-forms.demo', ['surveyForm' => $surveyForm->id, 'version' => $version->id, 'mode' => $alternateMode])
                : null,
        ];
    }

    private function templateUrl(SurveyForm $surveyForm): string
    {
        return SurveyFormResource::getUrl('view', ['record' => $surveyForm]);
    }

    /**
     * @param  Collection<int, SurveyQuestion>  $questions
     * @param  array<int|string, mixed>  $answers
     * @param  array<int|string, mixed>  $otherAnswers
     * @param  array<int|string, mixed>  $notes
     * @return list<array{label: string, value: string}>
     */
    private function recapAnswers(Collection $questions, array $answers, array $otherAnswers, array $notes): array
    {
        return $questions
            ->map(function (SurveyQuestion $question) use ($answers, $otherAnswers, $notes): array {
                $raw = $answers[$question->id] ?? null;
                $otherText = trim((string) ($otherAnswers[$question->id] ?? ''));
                $note = trim((string) ($notes[$question->id] ?? ''));

                return [
                    'label' => trim(strip_tags((string) $question->label)) ?: 'Pertanyaan',
                    'value' => $this->answerText($question, $raw, $otherText).($note !== '' ? ' · Catatan: '.$note : ''),
                ];
            })
            ->values()
            ->all();
    }

    private function answerText(SurveyQuestion $question, mixed $raw, string $otherText): string
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return '—';
        }

        if (in_array($question->type, ['multiple_grid', 'checkbox_grid'], true) && is_array($raw)) {
            $rows = array_values(array_map(
                fn ($row): string => is_array($row) ? trim((string) ($row['label'] ?? '')) : trim((string) $row),
                (array) ($question->config['grid_rows'] ?? []),
            ));

            return collect($raw)
                ->map(fn ($value, $index): string => ($rows[$index] ?? 'Baris '.((int) $index + 1)).': '.(is_array($value) ? implode(', ', $value) : (string) $value))
                ->implode('; ');
        }

        if (in_array($question->type, OtherChoiceAnswer::CHOICE_TYPES, true)) {
            $labels = $question->options->mapWithKeys(fn ($option): array => [(string) $option->id => (string) $option->label]);

            return collect(is_array($raw) ? $raw : [$raw])
                ->map(fn ($value): string => OtherChoiceAnswer::isSelected($value)
                    ? OtherChoiceAnswer::label((array) ($question->config ?? [])).': '.($otherText !== '' ? $otherText : '—')
                    : ($labels[(string) $value] ?? (string) $value))
                ->implode(', ');
        }

        if (is_object($raw) && method_exists($raw, 'getClientOriginalName')) {
            return 'Berkas: '.$raw->getClientOriginalName().' (tidak diunggah pada mode demo)';
        }

        return is_array($raw) ? implode(', ', array_map('strval', $raw)) : (string) $raw;
    }
}
