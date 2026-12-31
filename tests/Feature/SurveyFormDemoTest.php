<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\SurveyAnswer;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\OtherChoiceAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * @return array{form: SurveyForm, version: SurveyFormVersion, choice: SurveyQuestion, scale: SurveyQuestion, firstOption: SurveyOption}
 */
function createDemoTemplate(string $versionStatus = 'draft'): array
{
    $form = SurveyForm::create(['code' => 'FRM-DEMO', 'name' => 'Kuesioner Peserta Level-1', 'audience' => 'peserta', 'is_active' => true]);
    $version = SurveyFormVersion::create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => $versionStatus,
        'published_at' => $versionStatus === 'published' ? now() : null,
    ]);
    $section = SurveySection::create(['survey_form_version_id' => $version->id, 'code' => 'SEC-1', 'title' => 'Pengawas Ujian', 'sort_order' => 1]);

    $choice = SurveyQuestion::create([
        'survey_section_id' => $section->id,
        'code' => 'Q-1',
        'type' => 'radio',
        'label' => 'Pengawas memeriksa identitas peserta',
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
        'config' => ['allow_other' => true],
    ]);
    $firstOption = SurveyOption::create(['survey_question_id' => $choice->id, 'value' => 'option_1', 'label' => 'Iya', 'sort_order' => 1, 'is_active' => true]);
    SurveyOption::create(['survey_question_id' => $choice->id, 'value' => 'option_2', 'label' => 'Tidak', 'sort_order' => 2, 'is_active' => true]);

    $scale = SurveyQuestion::create([
        'survey_section_id' => $section->id,
        'code' => 'Q-2',
        'type' => 'linear_scale',
        'label' => 'Bahasa soal ujian mudah dimengerti',
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 2,
        'config' => ['min' => 1, 'max' => 4],
    ]);

    return compact('form', 'version', 'choice', 'scale', 'firstOption');
}

function createTemplateManager(bool $canViewTemplates = true): User
{
    Role::findOrCreate('admin', 'web');

    $manager = User::create([
        'name' => 'Pengelola Demo',
        'email' => 'pengelola.demo@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $manager->assignRole('admin');

    if ($canViewTemplates) {
        $manager->givePermissionTo(Permission::findOrCreate('View:SurveyForm', 'web'));
    }

    return $manager;
}

test('template managers can open the demo of a draft template with a sample exam session', function (): void {
    ['form' => $form, 'version' => $version, 'choice' => $choice] = createDemoTemplate('draft');

    $this->actingAs(createTemplateManager())
        ->get(route('admin.survey-forms.demo', ['surveyForm' => $form]))
        ->assertOk()
        ->assertSee('MODE DEMO')
        ->assertSee('Versi #1 (draf)')
        ->assertSee('Demo · Kuesioner Peserta Level-1')
        ->assertSee('Pengawas memeriksa identitas peserta')
        ->assertSee('name="answers_other['.$choice->id.']"', false)
        ->assertSee('action="'.e(route('admin.survey-forms.demo.submit', ['surveyForm' => $form->id, 'version' => $version->id, 'mode' => 'tuk_sewaktu_terpusat'])).'"', false);

    expect(AssessmentSession::query()->count())->toBe(0);
});

test('demo answers are validated like real submissions but never stored', function (): void {
    ['form' => $form, 'version' => $version, 'choice' => $choice, 'scale' => $scale] = createDemoTemplate();
    $manager = createTemplateManager();
    $submitUrl = route('admin.survey-forms.demo.submit', ['surveyForm' => $form->id, 'version' => $version->id]);

    $this->actingAs($manager)
        ->post($submitUrl, ['respondent_name' => 'Pengelola Demo', 'institution' => 'LKPP', 'has_issue' => '0'])
        ->assertSessionHasErrors(["answers.{$choice->id}", "answers.{$scale->id}"]);

    $this->actingAs($manager)
        ->post($submitUrl, [
            'respondent_name' => 'Pengelola Demo',
            'institution' => 'LKPP',
            'main_proctor_name' => 'Pengawas Contoh 1',
            'has_issue' => '0',
            'answers' => [$choice->id => OtherChoiceAnswer::VALUE, $scale->id => '4'],
            'answers_other' => [$choice->id => 'Hanya sebagian peserta'],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.survey-forms.demo.result', ['surveyForm' => $form->id, 'version' => $version->id, 'mode' => 'tuk_sewaktu_terpusat']));

    $this->actingAs($manager)
        ->get(route('admin.survey-forms.demo.result', ['surveyForm' => $form->id, 'version' => $version->id]))
        ->assertOk()
        ->assertSee('Demo selesai')
        ->assertSee('Lainnya: Hanya sebagian peserta')
        ->assertSee('Bahasa soal ujian mudah dimengerti');

    expect(SurveySubmission::query()->count())->toBe(0)
        ->and(SurveyAnswer::query()->count())->toBe(0)
        ->and(AssessmentSession::query()->count())->toBe(0);
});

test('the demo result page sends managers back to the demo when there is no finished demo', function (): void {
    ['form' => $form, 'version' => $version] = createDemoTemplate();

    $this->actingAs(createTemplateManager())
        ->get(route('admin.survey-forms.demo.result', ['surveyForm' => $form->id, 'version' => $version->id]))
        ->assertRedirect(route('admin.survey-forms.demo', ['surveyForm' => $form->id, 'version' => $version->id, 'mode' => 'tuk_sewaktu_terpusat']));
});

test('users without permission to view templates cannot open the demo', function (string $routeName): void {
    ['form' => $form] = createDemoTemplate();

    $this->actingAs(createTemplateManager(canViewTemplates: false))
        ->get(route($routeName, ['surveyForm' => $form]))
        ->assertForbidden();
})->with(['admin.survey-forms.demo', 'admin.survey-forms.preview']);

test('the demo can be tried inside phone, tablet, and laptop frames', function (): void {
    ['form' => $form, 'version' => $version] = createDemoTemplate();
    $query = ['surveyForm' => $form->id, 'version' => $version->id];

    $this->actingAs(createTemplateManager())
        ->get(route('admin.survey-forms.preview', ['surveyForm' => $form]))
        ->assertOk()
        ->assertSeeInOrder(['Versi #1 (draf)', 'HP', 'Tablet', 'Laptop'])
        ->assertSee('src="'.e(route('admin.survey-forms.demo', [...$query, 'mode' => 'tuk_sewaktu_terpusat'])).'"', false)
        ->assertSee(route('admin.survey-forms.preview', [...$query, 'mode' => 'tuk_sewaktu_tersebar']));
});
