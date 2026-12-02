<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyFormActivityLogs\Pages\ListSurveyFormActivityLogs;
use App\Filament\Resources\SurveyFormActivityLogs\SurveyFormActivityLogResource;
use App\Filament\Resources\SurveyForms\Pages\ViewSurveyForm;
use App\Filament\Resources\SurveyForms\RelationManagers\ActivityLogsRelationManager;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use App\Models\SurveyFormActivityLog;
use App\Models\User;
use App\Services\SurveyFormBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['peserta', 'pengawas', 'admin', 'super_admin', 'pimpinan'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
});

function createSurveyFormAuditUser(string $name, string $role): User
{
    $user = User::create([
        'name' => $name,
        'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);

    $user->assignRole($role);

    return $user;
}

function createSurveyFormAuditSession(string $name): AssessmentSession
{
    $type = QuestionnaireType::firstOrCreate(
        ['code' => 'uji_kompetensi'],
        ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true],
    );
    $level = QuestionnaireLevel::firstOrCreate(
        ['code' => 'level_1'],
        ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true],
    );

    return AssessmentSession::create([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => $name,
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Aula LKPP Jakarta',
        'status' => 'open',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(4),
    ]);
}

function createSurveyFormForAudit(string $name, ?AssessmentSession $session = null): SurveyForm
{
    return SurveyForm::create([
        'assessment_session_id' => $session?->id,
        'code' => strtoupper(str_replace(' ', '-', $name)),
        'name' => $name,
        'audience' => 'peserta',
        'is_active' => true,
    ]);
}

function grantSurveyFormPermissions(User $user): void
{
    $user->givePermissionTo(
        Permission::findOrCreate('Create:SurveyForm', 'web'),
        Permission::findOrCreate('Update:SurveyForm', 'web'),
    );
}

test('draft edits, publications, and template metadata changes create attributed audit entries', function (): void {
    $admin = createSurveyFormAuditUser('Audit Admin', 'super_admin');
    grantSurveyFormPermissions($admin);
    $this->actingAs($admin);

    expect(Gate::forUser($admin)->allows('create', SurveyForm::class))->toBeTrue();

    $form = createSurveyFormForAudit('Template Audit Peserta');
    $draft = SurveyFormBuilder::saveSections($form, [[
        'title' => 'Bagian Utama',
        'questions' => [
            ['label' => 'Apakah materi jelas?', 'type' => 'radio', 'is_required' => true, 'options' => [['label' => 'Ya'], ['label' => 'Tidak']]],
        ],
    ]], true);

    $form->update(['name' => 'Template Audit Diperbarui']);
    $updatedSections = SurveyFormBuilder::loadSections($form, $draft);
    $updatedSections[0]['questions'][0]['label'] = 'Apakah instruksi jelas?';
    SurveyFormBuilder::saveSections($form, $updatedSections);
    $publishedVersion = SurveyFormBuilder::publishVersion($form, 'Penyesuaian redaksi pertanyaan', $admin->id);

    $logs = $form->activityLogs()->orderBy('id')->get();

    expect($logs->pluck('event')->all())->toContain(
        'surveyform_created',
        'draft_saved',
        'surveyform_updated',
        'version_published',
    )
        ->and($logs->where('event', 'draft_saved'))->toHaveCount(2)
        ->and($logs->where('event', 'surveyquestion_created'))->toBeEmpty()
        ->and($publishedVersion->status)->toBe('published');

    $draftChange = $logs->where('event', 'draft_saved')->last();
    expect($draftChange->actor_id)->toBe($admin->id)
        ->and($draftChange->actor_role)->toBe('super_admin')
        ->and($draftChange->changes['version_diff']['modified_questions'][0]['previous_label'])->toBe('Apakah materi jelas?')
        ->and($draftChange->changes['version_diff']['modified_questions'][0]['label'])->toBe('Apakah instruksi jelas?');

    $metadataChange = $logs->firstWhere('event', 'surveyform_updated');
    expect($metadataChange->changes['name'])->toBe([
        'before' => 'Template Audit Peserta',
        'after' => 'Template Audit Diperbarui',
    ]);

    $publication = $logs->firstWhere('event', 'version_published');
    expect($publication->summary)->toContain('Penyesuaian redaksi pertanyaan')
        ->and($publication->changes['version_diff']['is_initial'])->toBeTrue();

    Gate::before(fn (): bool => true);

    $page = Livewire::actingAs($admin)
        ->test(ViewSurveyForm::class, ['record' => $form->fresh()])
        ->assertOk()
        ->assertDontSee('Buka semua riwayat');

    expect($page->instance()->getRelationManagers())->toContain(ActivityLogsRelationManager::class);

    Livewire::actingAs($admin)
        ->test(ActivityLogsRelationManager::class, [
            'ownerRecord' => $form->fresh(),
            'pageClass' => ViewSurveyForm::class,
        ])
        ->assertSee('Riwayat Perubahan')
        ->assertSee('Penyesuaian redaksi pertanyaan');
});

test('template audit history filters by activity, actor role, and date range', function (): void {
    $superAdmin = createSurveyFormAuditUser('Audit Super Admin', 'super_admin');
    $admin = createSurveyFormAuditUser('Audit Admin Filter', 'admin');
    $form = createSurveyFormForAudit('Template Audit Filter');

    $this->actingAs($superAdmin);
    $matchingLog = SurveyFormActivityLog::record(
        $form,
        'draft_saved',
        'SurveyFormVersion',
        1,
        'Draf sesuai filter.',
    );

    $this->actingAs($admin);
    $wrongRoleLog = SurveyFormActivityLog::record(
        $form,
        'draft_saved',
        'SurveyFormVersion',
        2,
        'Peran berbeda.',
    );

    $this->actingAs($superAdmin);
    $outsideDateLog = SurveyFormActivityLog::record(
        $form,
        'version_published',
        'SurveyFormVersion',
        3,
        'Di luar rentang tanggal.',
    );

    $matchingLog->update(['created_at' => '2025-03-10 09:00:00']);
    $wrongRoleLog->update(['created_at' => '2025-03-12 09:00:00']);
    $outsideDateLog->update(['created_at' => '2025-04-02 09:00:00']);

    Livewire::actingAs($superAdmin)
        ->test(ActivityLogsRelationManager::class, [
            'ownerRecord' => $form,
            'pageClass' => ViewSurveyForm::class,
        ])
        ->filterTable('event', 'draft_saved')
        ->filterTable('actor_role', 'super_admin')
        ->filterTable('created_at', [
            'from' => '2025-03-01',
            'until' => '2025-03-31',
        ])
        ->assertCanSeeTableRecords([$matchingLog])
        ->assertCanNotSeeTableRecords([$wrongRoleLog, $outsideDateLog])
        ->assertSee('Hasil Filter');
});

test('administrators can still open the hidden global audit history list', function (): void {
    $admin = createSurveyFormAuditUser('Global Audit Admin', 'admin');
    $form = createSurveyFormForAudit('Global Audit Template');
    $this->actingAs($admin);
    $log = SurveyFormActivityLog::record(
        $form,
        'draft_saved',
        'SurveyFormVersion',
        1,
        'Aktivitas pada daftar riwayat global.',
    );

    Livewire::actingAs($admin)
        ->test(ListSurveyFormActivityLogs::class)
        ->assertOk()
        ->assertSee('Riwayat Perubahan Template')
        ->assertSee($form->name)
        ->assertSee($log->summary);
});

test('supervisors only see logs for assigned sessions while administrators see all logs', function (): void {
    $admin = createSurveyFormAuditUser('Audit Administrator', 'admin');
    grantSurveyFormPermissions($admin);
    $supervisor = createSurveyFormAuditUser('Audit Supervisor', 'pengawas');
    $otherSupervisor = createSurveyFormAuditUser('Other Supervisor', 'pengawas');
    $participant = createSurveyFormAuditUser('Audit Participant', 'peserta');
    $manager = createSurveyFormAuditUser('Audit Manager', 'pimpinan');

    $assignedSession = createSurveyFormAuditSession('Sesi Pengawas A');
    $unassignedSession = createSurveyFormAuditSession('Sesi Pengawas B');
    $supervisor->assessmentPrograms()->attach($assignedSession->id, [
        'role' => 'pengawas',
        'assigned_by' => $admin->id,
    ]);
    $otherSupervisor->assessmentPrograms()->attach($unassignedSession->id, [
        'role' => 'pengawas',
        'assigned_by' => $admin->id,
    ]);

    $assignedLog = SurveyFormActivityLog::record(
        createSurveyFormForAudit('Template Sesi A', $assignedSession),
        'draft_saved',
        'SurveyFormVersion',
        1,
        'Aktivitas sesi yang ditugaskan.',
    );
    $unassignedLog = SurveyFormActivityLog::record(
        createSurveyFormForAudit('Template Sesi B', $unassignedSession),
        'draft_saved',
        'SurveyFormVersion',
        2,
        'Aktivitas sesi yang tidak ditugaskan.',
    );

    expect($supervisor->assessmentPrograms()
        ->wherePivot('role', 'pengawas')
        ->pluck('assessment_sessions.id')
        ->all())->toBe([$assignedSession->id]);

    $supervisorLogIds = SurveyFormActivityLog::query()->visibleTo($supervisor)->pluck('id')->all();
    expect(Gate::forUser($admin)->allows('viewAny', SurveyFormActivityLog::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $assignedLog->surveyForm))->toBeTrue()
        ->and(Gate::forUser($supervisor)->allows('view', $assignedLog))->toBeTrue()
        ->and(Gate::forUser($supervisor)->allows('view', $unassignedLog))->toBeFalse()
        ->and(Gate::forUser($participant)->allows('viewAny', SurveyFormActivityLog::class))->toBeFalse()
        ->and(Gate::forUser($participant)->allows('update', $assignedLog->surveyForm))->toBeFalse()
        ->and($supervisorLogIds)->toContain($assignedLog->id)
        ->not->toContain($unassignedLog->id)
        ->and(SurveyFormActivityLog::query()->visibleTo($admin)->count())->toBe(4);

    $this->actingAs($admin);
    expect(SurveyFormActivityLogResource::canViewAny())->toBeTrue()
        ->and(SurveyFormActivityLogResource::shouldRegisterNavigation())->toBeFalse();

    $this->actingAs($supervisor);
    expect(SurveyFormActivityLogResource::canViewAny())->toBeFalse()
        ->and(SurveyFormActivityLogResource::shouldRegisterNavigation())->toBeFalse();

    $this->actingAs($manager)
        ->post(route('admin.survey-forms.store'), [])
        ->assertForbidden();

    $response = $this->actingAs($supervisor)->get(route('home', ['tab' => 'audit']));
    $response->assertOk()
        ->assertSee('Aktivitas sesi yang ditugaskan.')
        ->assertDontSee('Aktivitas sesi yang tidak ditugaskan.');
});

test('supervisors only see related template logs for assigned sessions', function (): void {
    $admin = createSurveyFormAuditUser('Relation Admin', 'admin');
    $supervisor = createSurveyFormAuditUser('Relation Supervisor', 'pengawas');
    $assignedSession = createSurveyFormAuditSession('Template Session Assigned');
    $unassignedSession = createSurveyFormAuditSession('Template Session Unassigned');
    $supervisor->assessmentPrograms()->attach($assignedSession->id, [
        'role' => 'pengawas',
        'assigned_by' => $admin->id,
    ]);

    $form = createSurveyFormForAudit('Template with scoped history', $assignedSession);
    $visibleLog = SurveyFormActivityLog::record(
        $form,
        'draft_saved',
        'SurveyFormVersion',
        1,
        'Riwayat sesi yang ditugaskan.',
    );
    $hiddenLog = SurveyFormActivityLog::record(
        $form,
        'draft_saved',
        'SurveyFormVersion',
        2,
        'Riwayat sesi yang tidak ditugaskan.',
    );
    $hiddenLog->update(['assessment_session_id' => $unassignedSession->id]);

    Livewire::actingAs($supervisor)
        ->test(ActivityLogsRelationManager::class, [
            'ownerRecord' => $form,
            'pageClass' => ViewSurveyForm::class,
        ])
        ->assertCanSeeTableRecords([$visibleLog])
        ->assertCanNotSeeTableRecords([$hiddenLog]);
});

test('audit activity details escape question text before rendering', function (): void {
    $dangerousText = '<script>alert("audit")</script>';
    $activityLog = SurveyFormActivityLog::make([
        'summary' => $dangerousText,
        'actor_name' => 'Admin',
        'actor_role' => 'admin',
        'created_at' => now(),
        'changes' => [
            'version_diff' => [
                'summary_line' => $dangerousText,
                'added_questions' => [
                    ['label' => $dangerousText, 'type' => 'Teks', 'section' => 'Bagian', 'is_required' => false],
                ],
            ],
        ],
    ]);

    $html = view('filament.resources.survey-forms.partials.activity-log-entry', [
        'activityLog' => $activityLog,
    ])->render();

    expect($html)->toContain('&lt;script&gt;')
        ->not->toContain($dangerousText);
});
