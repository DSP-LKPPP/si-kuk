<?php

declare(strict_types=1);

use App\Models\SurveyForm;
use App\Models\SurveyQuestion;
use App\Services\SurveyFormBuilder;
use App\Support\AnswerRule;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * Template dengan satu pertanyaan, dicoba lewat mode demo yang memakai validasi pengisian sungguhan.
 *
 * @param  array<string, mixed>  $question
 * @return array{form: SurveyForm, question: SurveyQuestion}
 */
function answerRuleTemplate(array $question): array
{
    $form = SurveyForm::create(['code' => 'RULE', 'name' => 'Template Aturan', 'audience' => 'pengawas', 'is_active' => true]);
    $version = SurveyFormBuilder::saveSections($form, [['title' => 'Bagian', 'questions' => [['label' => 'Pertanyaan uji', 'is_required' => false, ...$question]]]], true);

    return ['form' => $form, 'question' => $version->sections->first()->questions->first()];
}

/**
 * @return array<string, mixed>
 */
function answerRulePayload(int $questionId, mixed $answer, ?string $note = null): array
{
    return ['respondent_name' => 'Pengawas', 'has_issue' => '0', 'answers' => [$questionId => $answer], 'answers_note' => [$questionId => $note]];
}

beforeEach(function (): void {
    $manager = UserFactory::new()->create(['account_status' => 'approved']);
    $manager->assignRole(Role::findOrCreate('admin', 'web'));
    $manager->givePermissionTo(Permission::findOrCreate('View:SurveyForm', 'web'));
    $this->actingAs($manager);
});

test('answers must follow the rule set by the admin', function (string $type, array $config, string $answer, bool $isAccepted): void {
    ['form' => $form, 'question' => $question] = answerRuleTemplate(['type' => $type, 'config' => $config]);

    $response = $this->post(route('admin.survey-forms.demo.submit', $form), answerRulePayload($question->id, $answer));

    $isAccepted ? $response->assertSessionHasNoErrors()->assertRedirectContains('/demo/selesai') : $response->assertSessionHasErrors("answers.{$question->id}");
})->with([
    'digits' => ['text', ['answer_format' => 'digits'], '0812', true],
    'digits with a letter' => ['text', ['answer_format' => 'digits'], '0812a', false],
    'digits with a symbol' => ['text', ['answer_format' => 'digits'], '08-12', false],
    'exact length' => ['text', ['answer_format' => 'digits', 'min_length' => '16', 'max_length' => '16'], '3201010101010001', true],
    'too short' => ['text', ['answer_format' => 'digits', 'min_length' => '16', 'max_length' => '16'], '3201', false],
    'person name' => ['text', ['answer_format' => 'letters'], "Siti Nur'aini, S.E.", true],
    'person name with a digit' => ['text', ['answer_format' => 'letters'], 'Siti 2', false],
    'letters and digits' => ['text', ['answer_format' => 'alphanumeric'], 'Ruang 12', true],
    'letters and digits with a symbol' => ['text', ['answer_format' => 'alphanumeric'], 'Ruang #12', false],
    'broken email' => ['text', ['answer_format' => 'email'], 'bukan email', false],
    'paragraph too short' => ['textarea', ['min_length' => '20'], 'Pendek', false],
    'number in range' => ['number', ['number_min' => '0', 'number_max' => '100'], '87.5', true],
    'number above range' => ['number', ['number_min' => '0', 'number_max' => '100'], '101', false],
    'number with decimals when whole numbers are asked' => ['number', ['number_integer' => true], '8.5', false],
    'optional answer left empty' => ['text', ['answer_format' => 'digits', 'min_length' => '16'], '', true],
    'rule left over from another question type' => ['textarea', ['answer_format' => 'digits'], 'Bebas ditulis', true],
    'maximum below minimum is ignored' => ['text', ['min_length' => '5', 'max_length' => '2'], 'Cukup panjang', true],
]);

test('respondents see the rule and get a matching keyboard', function (): void {
    ['form' => $form] = answerRuleTemplate(['type' => 'text', 'config' => ['answer_format' => 'digits', 'min_length' => 16, 'max_length' => 16]]);

    $this->get(route('admin.survey-forms.demo', $form))
        ->assertOk()
        ->assertSee('Hanya angka, 16 digit.')
        ->assertSee('inputmode="numeric" minlength="16" maxlength="16" data-answer-format="digits"', false);
});

test('a follow-up question uses its own wording and can be required', function (bool $isRequired): void {
    ['form' => $form, 'question' => $question] = answerRuleTemplate([
        'type' => 'radio', 'options' => [['label' => 'Iya'], ['label' => 'Tidak']],
        'config' => ['note_when' => 'Iya', 'note_label' => 'Jelaskan alasannya', 'note_input' => 'short', 'note_required' => $isRequired],
    ]);
    $yes = (string) $question->options->firstWhere('label', 'Iya')->id;

    $this->get(route('admin.survey-forms.demo', $form))->assertOk()->assertSee('Jelaskan alasannya')
        ->assertSee('<input class="input" type="text" id="choice-note-'.$question->id.'"', false);

    $response = $this->post(route('admin.survey-forms.demo.submit', $form), answerRulePayload($question->id, $yes));
    $isRequired ? $response->assertSessionHasErrors("answers_note.{$question->id}") : $response->assertSessionHasNoErrors()->assertRedirectContains('/demo/selesai');
})->with(['required' => true, 'optional' => false]);

test('the rule is described in plain words', function (string $type, array $config, ?string $hint): void {
    expect(AnswerRule::hint($type, $config))->toBe($hint);
})->with([
    ['text', [], null],
    ['text', ['min_length' => 3, 'max_length' => 50], '3 sampai 50 karakter.'],
    ['text', ['answer_format' => 'email', 'min_length' => 3], 'Alamat email.'],
    ['number', ['number_integer' => true, 'number_min' => 1], 'Angka bulat tanpa koma, minimal 1.'],
]);
