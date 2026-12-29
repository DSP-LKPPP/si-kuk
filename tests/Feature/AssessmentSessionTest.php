<?php

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\ViewAssessmentSession;
use App\Filament\Resources\AssessmentSessions\RelationManagers\AsesorRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\IssuesRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PelaksanaRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PengawasRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PesertaRelationManager;
use App\Models\AssessmentSession;
use App\Models\SurveyAnswer;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveySubmission;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

test('generates a unique slug from the program name when creating and renaming programs', function () {
    Schema::create('assessment_sessions', function (Blueprint $table): void {
        $table->id();
        $table->string('code', 80)->unique();
        $table->string('name');
        $table->string('delivery_mode')->nullable();
        $table->timestamps();
    });

    $firstProgram = AssessmentSession::query()->create([
        'name' => 'Uji Kompetensi PBJ Level 1 Boyolali',
        'code' => 'kode-manual',
    ]);
    $secondProgram = AssessmentSession::query()->create([
        'name' => 'Uji Kompetensi PBJ Level 1 Boyolali',
        'code' => 'kode-manual',
    ]);

    $firstProgram->update(['name' => 'Uji Kompetensi PBJ Level 2 Boyolali']);

    expect($firstProgram->fresh()->code)->toBe('uji-kompetensi-pbj-level-2-boyolali');
    expect($secondProgram->fresh()->code)->toBe('uji-kompetensi-pbj-level-1-boyolali-2');
});

test('clears the location when a program is online and keeps it for onsite programs', function () {
    Schema::create('assessment_sessions', function (Blueprint $table): void {
        $table->id();
        $table->string('code', 80)->unique();
        $table->string('name');
        $table->string('delivery_mode')->nullable();
        $table->string('location')->nullable();
        $table->timestamps();
    });

    $onlineProgram = AssessmentSession::query()->create([
        'name' => 'Program Uji Kompetensi Daring',
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Jakarta',
    ]);
    $onsiteProgram = AssessmentSession::query()->create([
        'name' => 'Program Uji Kompetensi Tatap Muka',
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Aula LKPP, Jakarta',
    ]);

    $onlineProgram->update(['delivery_mode' => 'online']);

    expect($onlineProgram->fresh()->location)->toBeNull();
    expect($onsiteProgram->fresh()->location)->toBe('Aula LKPP, Jakarta');
});

test('renders submission detail modal with question labels and formatted answers', function () {
    $session = new AssessmentSession(['name' => 'Uji Kompetensi PBJ Level 1']);
    $form = new SurveyForm(['name' => 'Instrumen Evaluasi Peserta']);
    $version = new SurveyFormVersion(['version' => 1]);
    $version->setRelation('form', $form);

    $section = new SurveySection(['title' => 'Evaluasi Pelaksanaan Ujian', 'order' => 1]);
    $section->id = 10;

    $question1 = new SurveyQuestion([
        'survey_section_id' => 10,
        'label' => 'Apakah pelaksanaan ujian dimulai tepat sesuai jadwal waktu yang ditentukan?',
        'type' => 'radio',
        'is_required' => true,
        'order' => 1,
    ]);
    $question1->id = 101;
    $question1->setRelation('section', $section);
    $question1->setRelation('options', collect([
        new SurveyOption(['label' => 'Iya', 'value' => 'Iya']),
        new SurveyOption(['label' => 'Tidak', 'value' => 'Tidak']),
    ]));

    $question2 = new SurveyQuestion([
        'survey_section_id' => 10,
        'label' => 'Bagaimana tingkat kepuasan Anda terhadap fasilitas ruang ujian?',
        'type' => 'linear_scale',
        'config' => ['scale_max' => 4],
        'order' => 2,
    ]);
    $question2->id = 102;
    $question2->setRelation('section', $section);
    $question2->setRelation('options', collect([
        new SurveyOption(['label' => '1', 'value' => '1']),
        new SurveyOption(['label' => '2', 'value' => '2']),
        new SurveyOption(['label' => '3', 'value' => '3']),
        new SurveyOption(['label' => '4', 'value' => '4']),
    ]));

    $section->setRelation('questions', collect([$question1, $question2]));
    $version->setRelation('sections', collect([$section]));

    $answer1 = new SurveyAnswer([
        'survey_question_id' => 101,
        'value_text' => 'Iya',
    ]);
    $answer1->setRelation('question', $question1);
    $answer1->setRelation('options', collect());

    $answer2 = new SurveyAnswer([
        'survey_question_id' => 102,
        'value_number' => 4,
    ]);
    $answer2->setRelation('question', $question2);
    $answer2->setRelation('options', collect());

    $submission = new SurveySubmission([
        'respondent_type' => 'peserta',
        'respondent_name' => 'Budi Santoso',
        'identity_number' => '317400000051',
        'respondent_identifier' => 'budi@example.com',
        'institution_name' => 'LKPP',
        'status' => 'submitted',
        'source' => 'import',
        'submitted_at' => now(),
    ]);
    $submission->setRelation('assessmentSession', $session);
    $submission->setRelation('formVersion', $version);
    $submission->setRelation('answers', collect([$answer1, $answer2]));

    expect($answer1->question()->getForeignKeyName())->toBe('survey_question_id');

    $html = view('filament.resources.assessment-sessions.modals.submission-detail', [
        'submission' => $submission,
    ])->render();

    expect($html)
        ->toContain('Budi Santoso')
        ->toContain('********0051')
        ->not->toContain('317400000051')
        ->toContain('Evaluasi Pelaksanaan Ujian')
        ->toContain('Apakah pelaksanaan ujian dimulai tepat sesuai jadwal waktu yang ditentukan?')
        ->toContain('Bagaimana tingkat kepuasan Anda terhadap fasilitas ruang ujian?')
        ->toContain('Iya')
        ->toContain('4 <small>/ 4</small>');
});

test('places relation manager tabs at the top with Ringkasan as the content tab', function () {
    $page = new EditAssessmentSession;
    $editPage = new EditAssessmentSession;
    $viewPage = new ViewAssessmentSession;

    expect($page->hasCombinedRelationManagerTabsWithContent())->toBeTrue();
    expect($page->getContentTabLabel())->toBe('Ringkasan');
    expect($editPage->hasCombinedRelationManagerTabsWithContent())->toBeTrue();
    expect($editPage->getContentTabLabel())->toBe('Ringkasan');
    expect($viewPage->hasCombinedRelationManagerTabsWithContent())->toBeTrue();
    expect($viewPage->getContentTabLabel())->toBe('Ringkasan');
    expect(array_keys(AssessmentSessionResource::getPages()))->toBe(['index', 'create', 'view', 'edit']);
    expect(AssessmentSessionResource::getRelations())->toBe([
        PesertaRelationManager::class,
        PengawasRelationManager::class,
        PelaksanaRelationManager::class,
        AsesorRelationManager::class,
        IssuesRelationManager::class,
    ]);
});
