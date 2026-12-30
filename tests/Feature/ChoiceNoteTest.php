<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyForms\Pages\EditSurveyForm;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAnswer;
use App\Models\SurveyForm;
use App\Models\SurveyQuestion;
use App\Services\SurveyFormBuilder;
use App\Services\SurveyResultImportService;
use App\Support\ChoiceNote;
use App\Support\LevelOneForms;
use Database\Factories\UserFactory;
use Database\Seeders\LevelOneTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana', 'super_admin'] as $role) {
        Role::findOrCreate($role, 'web');
    }
    $this->seed(LevelOneTemplateSeeder::class);
    $this->form = SurveyForm::query()->where('code', LevelOneTemplateSeeder::formCode('peserta'))->sole();
    $this->question = SurveyQuestion::query()->with('options')->where('label', 'like', 'Presentasi dan Demo Aplikasi%')->sole();
    $this->participant = UserFactory::new()->create(['account_status' => 'approved']);
    $this->participant->forceFill(['terms_accepted_at' => now()])->save();
    $this->participant->assignRole('peserta');
    $this->session = AssessmentSession::query()->create([
        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', 'level_1')->sole()->id,
        'name' => 'Ujian Level 1', 'delivery_mode' => 'tuk_sewaktu_terpusat', 'location' => 'Aula', 'status' => 'open',
        'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(4),
    ]);
    $this->session->sessionMembers()->create(['user_id' => $this->participant->id, 'full_name' => $this->participant->name, 'role' => 'peserta']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function noteSubmission(SurveyForm $form, SurveyQuestion $question, mixed $answer, array $overrides = []): array
{
    $answers = $form->versions()->sole()->sections->flatMap->questions
        ->reject(fn (SurveyQuestion $item): bool => isset($item->config['show_if_question']))
        ->mapWithKeys(fn (SurveyQuestion $item): array => [$item->id => $item->type === 'linear_scale' ? '4' : (string) $item->options->first()->id])
        ->put($question->id, $answer)->all();

    return ['respondent_name' => 'Peserta', 'institution' => 'LKPP', 'has_issue' => '0', 'answers' => $answers, ...$overrides];
}

function optionId(SurveyQuestion $question, string $label): string
{
    return (string) $question->options->firstWhere('label', $label)->id;
}

it('asks for one answer and keeps the note closed until the unexpected answer is chosen', function (): void {
    $this->actingAs($this->participant)->get(route('portal.program.open', $this->session))
        ->assertOk()
        ->assertSee('<input type="radio" name="answers['.$this->question->id.']" value="'.optionId($this->question, 'Tidak').'"', false)
        ->assertSee('data-choice-note="answers['.$this->question->id.']" data-note-value="'.optionId($this->question, 'Tidak').'"  hidden', false)
        ->assertDontSee('mohon dapat menambahkan catatan');
});

it('stores the note apart from the answer', function (): void {
    $this->actingAs($this->participant)->post(route('portal.program.submit', $this->session), noteSubmission(
        $this->form, $this->question, optionId($this->question, 'Tidak'), ['answers_note' => [$this->question->id => ' Suara tidak terdengar ']],
    ))->assertSessionHasNoErrors();

    $answer = SurveyAnswer::query()->where('survey_question_id', $this->question->id)->sole();
    expect($answer->value_text)->toBe('Tidak')
        ->and($answer->note())->toBe('Suara tidak terdengar')
        ->and($answer->options->pluck('label')->all())->toBe(['Tidak']);
});

it('drops a note that belongs to the other answer', function (): void {
    $this->actingAs($this->participant)->post(route('portal.program.submit', $this->session), noteSubmission(
        $this->form, $this->question, optionId($this->question, 'Iya'), ['answers_note' => [$this->question->id => 'Sisa catatan']],
    ))->assertSessionHasNoErrors();

    expect(SurveyAnswer::query()->where('survey_question_id', $this->question->id)->sole()->note())->toBeNull();
});

it('rejects both answers at once and still reopens the form', function (): void {
    $this->actingAs($this->participant)->from(route('portal.program.open', $this->session))->followingRedirects()
        ->post(route('portal.program.submit', $this->session), noteSubmission(
            $this->form, $this->question, [optionId($this->question, 'Iya'), optionId($this->question, 'Tidak')],
        ))->assertOk()->assertSee('Mohon periksa kembali isian Anda');

    expect(SurveyAnswer::query()->count())->toBe(0);
});

it('only insists on the note when the template says so', function (): void {
    $payload = noteSubmission($this->form, $this->question, optionId($this->question, 'Tidak'));
    $this->question->update(['config' => [...$this->question->config, ChoiceNote::CONFIG_REQUIRED => true]]);

    $this->actingAs($this->participant)->post(route('portal.program.submit', $this->session), $payload)
        ->assertSessionHasErrors("answers_note.{$this->question->id}");

    $this->question->update(['config' => [...$this->question->config, ChoiceNote::CONFIG_REQUIRED => false]]);
    $this->post(route('portal.program.submit', $this->session), $payload)->assertSessionHasNoErrors();
});

it('asks for the note on yes when yes is the unexpected answer', function (): void {
    $noteWhen = collect(LevelOneForms::definitions()['peserta']['sections'][2]['questions'])->pluck('config.note_when', 'label');

    expect($noteWhen)->toHaveCount(7)
        ->and($noteWhen->filter(fn (string $answer): bool => $answer === 'Iya')->keys()->sole())->toContain('memainkan gadget');
});

it('separates the note from google form answers and refuses contradictions', function (string $value, ?string $normalized): void {
    $config = [ChoiceNote::CONFIG_ANSWER => 'Tidak'];

    expect(SurveyResultImportService::normalizeImportedAnswer('radio', $value, ['Iya', 'Tidak'], $config))->toBe($normalized)
        ->and(SurveyResultImportService::isValidImportedAnswer('radio', $value, ['Iya', 'Tidak'], $config))->toBe($normalized !== null);
})->with([
    'answer only' => ['Ya', 'Iya'],
    'answer and note' => ['tidak, kipas mati, lampu redup', 'Tidak, kipas mati, lampu redup'],
    'note that starts with the other word' => ['Iya, tidak ada kendala', 'Iya, tidak ada kendala'],
    'both answers' => ['Iya, Tidak', null],
    'both answers and a note' => ['Iya, Tidak, bingung', null],
    'note only' => ['kipas mati', null],
]);

it('converts the old checkbox questions together with their answers', function (): void {
    $migration = require database_path('migrations/2026_12_30_150412_convert_yes_no_checkbox_questions_to_single_choice.php');
    $gadget = SurveyQuestion::query()->where('label', 'like', 'Pengawas ujian sering memainkan gadget%')->sole();
    $migration->down();
    expect($this->question->refresh()->type)->toBe('checkbox')->and($gadget->refresh()->help_text)->toContain('"iya"');

    $answers = collect([['Tidak', 'Terlalu cepat'], ['Iya'], ['Iya', 'Tidak']])->map(function (array $values): SurveyAnswer {
        $submission = $this->session->submissions()->create(['survey_form_version_id' => $this->form->versions()->sole()->id, 'respondent_type' => 'peserta', 'status' => 'submitted']);

        return $submission->answers()->create(['survey_question_id' => $this->question->id, 'value_text' => implode(', ', $values), 'value_json' => $values]);
    });
    $migration->up();

    expect($this->question->refresh()->type)->toBe('radio')
        ->and($this->question->help_text)->toBeNull()
        ->and($this->question->config)->toHaveKey('note_when', 'Tidak')->not->toHaveKey('allow_other')
        ->and($gadget->refresh()->config['note_when'])->toBe('Iya')
        ->and(SurveyQuestion::query()->where('label', 'like', 'Menurut saya, faktor%')->sole()->type)->toBe('checkbox')
        ->and($answers[0]->refresh()->value_text)->toBe('Tidak')
        ->and($answers[0]->note())->toBe('Terlalu cepat')
        ->and($answers[1]->refresh()->value_json)->toBeNull()
        ->and($answers[2]->refresh()->value_text)->toBe('Iya, Tidak');
});

it('keeps the note setting when the template is edited', function (): void {
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->forceFill(['terms_accepted_at' => now()])->save();
    $admin->assignRole('super_admin');

    Livewire::actingAs($admin)->test(EditSurveyForm::class, ['record' => $this->form])->assertSee('Munculkan catatan bila jawabannya');
    $this->put(route('admin.survey-forms.update', $this->form), [
        'name' => $this->form->name, 'audience' => 'peserta', 'sections' => json_encode(SurveyFormBuilder::loadSections($this->form)),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $latest = $this->form->versions()->orderByDesc('version')->first();
    $question = $latest->sections->flatMap->questions->first(fn (SurveyQuestion $question): bool => str_starts_with($question->label, 'Presentasi dan Demo Aplikasi'));
    expect($question->type)->toBe('radio')->and($question->config['note_when'])->toBe('Tidak');
});

it('lets the admin decide whether the note is required', function (bool $isRequired): void {
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->forceFill(['terms_accepted_at' => now()])->save();
    $admin->assignRole('super_admin');
    $sections = SurveyFormBuilder::loadSections($this->form);
    foreach ($sections as &$section) {
        foreach ($section['questions'] as &$question) {
            if (isset($question['config']['note_when'])) {
                $question['config']['note_required'] = $isRequired;
            }
        }
    }
    unset($section, $question);

    $this->actingAs($admin)->put(route('admin.survey-forms.update', $this->form), [
        'name' => $this->form->name, 'audience' => 'peserta', 'sections' => json_encode($sections),
    ])->assertSessionHasNoErrors();
    SurveyFormBuilder::publishVersion($this->form->refresh(), 'Aturan catatan');

    $notes = $this->session->refresh()->resolveActiveFormVersion('peserta')->sections->flatMap->questions->filter(fn (SurveyQuestion $question): bool => ChoiceNote::triggerOption($question) !== null);
    $label = $isRequired ? 'Mohon tambahkan catatan <span class="req">*</span>' : 'Mohon tambahkan catatan <small>(opsional)</small>';

    expect($notes)->toHaveCount(7)
        ->and($notes->every(fn (SurveyQuestion $question): bool => ChoiceNote::isRequired($question) === $isRequired))->toBeTrue();
    $this->actingAs($this->participant)->get(route('portal.program.open', $this->session))->assertOk()->assertSee($label, false);
})->with(['required' => true, 'optional' => false]);
