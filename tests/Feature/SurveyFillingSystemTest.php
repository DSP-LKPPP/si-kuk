<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyForms\Pages\EditSurveyForm;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\SurveyFormBuilder;
use App\Services\SurveySubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana', 'admin', 'super_admin'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
});

function createOpenAssessmentSession(array $overrides = []): AssessmentSession
{
    $type = QuestionnaireType::firstOrCreate(
        ['code' => 'uji_kompetensi'],
        ['name' => 'Kuesioner Uji Kompetensi', 'is_active' => true],
    );
    $level = QuestionnaireLevel::firstOrCreate(
        ['code' => 'level_1'],
        ['name' => 'PBJP Level 1', 'sort_order' => 1, 'is_active' => true],
    );

    return AssessmentSession::create(array_merge([
        'questionnaire_type_id' => $type->id,
        'questionnaire_level_id' => $level->id,
        'name' => 'Pelaksanaan Ujian PBJP Gelombang 1',
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Aula LKPP Jakarta',
        'status' => 'open',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(4),
        'registered_participants' => 30,
    ], $overrides));
}

function rosterParticipant(AssessmentSession $session, User $user): void
{
    $session->sessionMembers()->create([
        'user_id' => $user->id,
        'full_name' => $user->name,
        'email' => $user->email,
        'role' => 'peserta',
    ]);
}

test('unauthenticated users must log in before accessing the questionnaire', function (): void {
    $session = createOpenAssessmentSession();

    $response = $this->get(route('portal.program.open', $session));

    $response->assertRedirect(route('portal.login'));
});

test('google oauth login creates user, social account, and links legacy submissions', function (): void {
    config([
        'services.google.client_id' => 'test-google-client-id',
        'services.google.client_secret' => 'test-google-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $session = createOpenAssessmentSession();
    $form = SurveyForm::create([
        'code' => 'FRM-LEGACY',
        'name' => 'Form Legacy',
        'audience' => 'peserta',
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
    ]);

    $legacySubmission = SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $session->id,
        'user_id' => null,
        'respondent_type' => 'peserta',
        'respondent_name' => 'Siti Aminah',
        'respondent_email' => 'siti.aminah@example.com',
        'status' => 'submitted',
        'submitted_at' => now()->subDay(),
    ]);

    $redirectResponse = $this->get(route('portal.auth.google'));
    $redirectResponse->assertRedirect();
    $state = session('oauth_google_state');
    expect($state)->not->toBeEmpty();

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'fake-google-access-token',
        ], 200),
        'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
            'sub' => 'google-uid-998877',
            'email' => 'siti.aminah@example.com',
            'name' => 'Siti Aminah',
            'picture' => 'https://example.com/avatar.png',
        ], 200),
    ]);

    $callbackResponse = $this->get(route('portal.auth.google.callback', [
        'code' => 'fake-auth-code',
        'state' => $state,
    ]));

    $callbackResponse->assertRedirect(route('home'));
    $this->assertAuthenticated();

    $user = User::where('email', 'siti.aminah@example.com')->firstOrFail();
    expect($user->hasRole('peserta'))->toBeTrue();
    expect($user->socialAccounts()->where('provider', 'google')->where('provider_user_id', 'google-uid-998877')->exists())->toBeTrue();
    expect($legacySubmission->fresh()->user_id)->toBe($user->id);
});

test('only open sessions within starts_at and ends_at window can be accessed or submitted', function (): void {
    $user = User::create([
        'name' => 'Budi Peserta',
        'email' => 'budi@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $user->forceFill(['terms_accepted_at' => now()])->save();
    $user->assignRole('peserta');

    $openSession = createOpenAssessmentSession(['name' => 'Sesi Aktif']);
    $draftSession = createOpenAssessmentSession(['name' => 'Sesi Draft', 'status' => 'draft']);
    $closedSession = createOpenAssessmentSession(['name' => 'Sesi Ditutup', 'status' => 'closed']);
    $futureSession = createOpenAssessmentSession([
        'name' => 'Sesi Belum Mulai',
        'starts_at' => now()->addHours(2),
        'ends_at' => now()->addHours(5),
    ]);
    $expiredSession = createOpenAssessmentSession([
        'name' => 'Sesi Sudah Lewat',
        'starts_at' => now()->subDays(8),
        'ends_at' => now()->subDays(7)->subMinute(),
        'questionnaire_deadline_at' => now()->subMinute(),
    ]);

    foreach ([$openSession, $draftSession, $closedSession, $futureSession, $expiredSession] as $rosteredSession) {
        rosterParticipant($rosteredSession, $user);
    }

    $this->actingAs($user)
        ->get(route('home', ['tab' => 'survei']))
        ->assertOk()
        ->assertSee('Sesi Aktif')
        ->assertDontSee('Sesi Draft')
        ->assertDontSee('Sesi Ditutup')
        ->assertDontSee('Sesi Belum Mulai')
        ->assertDontSee('Sesi Sudah Lewat');

    $this->actingAs($user)
        ->get(route('portal.program.open', $openSession))
        ->assertOk()
        ->assertSee('Sesi Aktif');

    foreach ([$draftSession, $closedSession, $futureSession, $expiredSession] as $blockedSession) {
        $this->actingAs($user)
            ->get(route('portal.program.open', $blockedSession))
            ->assertRedirect(route('home', ['tab' => 'survei']));

        $this->actingAs($user)
            ->post(route('portal.program.submit', $blockedSession), [
                'respondent_name' => 'Budi Peserta',
                'respondent_email' => 'budi@example.com',
                'assessment_date' => now()->toDateString(),
                'institution' => 'LKPP',
                'has_issue' => '0',
            ])
            ->assertRedirect(route('home', ['tab' => 'survei']));
    }

    expect(SurveySubmission::count())->toBe(0);
});

test('peserta added to an onsite session sees it in the portal and can open its questionnaire', function (): void {
    $participant = User::create([
        'name' => 'Peserta Daerah',
        'email' => 'peserta.daerah@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $participant->forceFill(['terms_accepted_at' => now()])->save();
    $participant->assignRole('peserta');
    $proctor = User::create([
        'name' => 'Pengawas Daerah',
        'email' => 'pengawas.daerah@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $proctor->forceFill(['terms_accepted_at' => now()])->save();
    $proctor->assignRole('pengawas');

    $onsiteSession = createOpenAssessmentSession(['name' => 'Ujian Daerah Peserta Terdaftar']);
    $onlineSession = createOpenAssessmentSession([
        'name' => 'Ujian Online Khusus Peserta',
        'delivery_mode' => 'online',
    ]);
    rosterParticipant($onsiteSession, $participant);
    rosterParticipant($onlineSession, $participant);
    $onsiteSession->assignStaff('pengawas', [$proctor->id]);

    $this->actingAs($participant)
        ->get(route('home', ['tab' => 'survei']))
        ->assertOk()
        ->assertSee('Ujian Daerah Peserta Terdaftar')
        ->assertSee('Ujian Online Khusus Peserta');

    $response = $this->actingAs($participant)
        ->get(route('portal.program.open', $onsiteSession))
        ->assertOk()
        ->assertViewHas('audience', 'peserta');

    expect($response->viewData('version')->sections->flatMap->questions)->not->toBeEmpty();

    $this->actingAs($proctor)
        ->get(route('home', ['tab' => 'survei']))
        ->assertOk()
        ->assertSee('Ujian Daerah Peserta Terdaftar')
        ->assertDontSee('Ujian Online Khusus Peserta');
});

test('peserta cannot see, open, or submit a session they are not registered in', function (string $deliveryMode): void {
    $participant = User::create([
        'name' => 'Peserta Lain',
        'email' => 'peserta.lain@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $participant->forceFill(['terms_accepted_at' => now()])->save();
    $participant->assignRole('peserta');
    $otherParticipant = User::create([
        'name' => 'Peserta Terdaftar',
        'email' => 'peserta.terdaftar@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $otherParticipant->forceFill(['terms_accepted_at' => now()])->save();
    $otherParticipant->assignRole('peserta');

    $session = createOpenAssessmentSession([
        'name' => 'Data Pelaksanaan Ujian A',
        'delivery_mode' => $deliveryMode,
    ]);
    rosterParticipant($session, $otherParticipant);

    $this->actingAs($participant)
        ->get(route('home', ['tab' => 'survei']))
        ->assertOk()
        ->assertDontSee('Data Pelaksanaan Ujian A');

    $this->actingAs($participant)
        ->get(route('portal.program.open', $session))
        ->assertRedirect(route('home', ['tab' => 'survei']))
        ->assertSessionHasErrors('survey');

    $this->actingAs($participant)
        ->post(route('portal.program.submit', $session), [
            'respondent_name' => 'Peserta Lain',
            'institution' => 'LKPP',
            'has_issue' => '0',
        ])
        ->assertRedirect(route('home', ['tab' => 'survei']))
        ->assertSessionHasErrors('survey');

    expect(SurveySubmission::count())->toBe(0);
})->with([
    'onsite' => ['ujian_daerah'],
    'online' => ['online'],
]);

test('peserta added manually by email without an account link can fill the questionnaire', function (): void {
    $participant = User::create([
        'name' => 'Peserta Manual',
        'email' => 'peserta.manual@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $participant->forceFill(['terms_accepted_at' => now()])->save();
    $participant->assignRole('peserta');

    $session = createOpenAssessmentSession(['name' => 'Ujian Daftar Manual']);
    $session->sessionMembers()->create([
        'full_name' => 'Peserta Manual',
        'email' => 'Peserta.Manual@example.com',
        'role' => 'peserta',
    ]);

    $this->actingAs($participant)
        ->get(route('home', ['tab' => 'survei']))
        ->assertOk()
        ->assertSee('Ujian Daftar Manual');

    $this->actingAs($participant)
        ->get(route('portal.program.open', $session))
        ->assertOk();
});

test('peserta and pengawas can submit questionnaires with structured attributes, answers, issues, and attendance cross-check', function (): void {
    $session = createOpenAssessmentSession([
        'name' => 'BKD Provinsi Jawa Barat',
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Aula BKD Bandung',
        'registered_participants' => 25,
        'metadata' => [
            'proctors' => ['Pengawas Hendra', 'Pengawas Rina'],
            'issue_handlers' => ['Tim Teknis TUK Jabar'],
        ],
    ]);

    expect($session->availableProctorOptions())->toBe(['Pengawas Hendra', 'Pengawas Rina'])
        ->and($session->availableIssueHandlerOptions())->toBe([]);

    $form = SurveyForm::create([
        'assessment_session_id' => $session->id,
        'code' => 'FRM-PESERTA-JABAR',
        'name' => 'Evaluasi Peserta Jabar',
        'audience' => 'peserta',
        'is_active' => true,
    ]);
    $version = SurveyFormVersion::create([
        'survey_form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
        'published_at' => now(),
    ]);
    $section = SurveySection::create([
        'survey_form_version_id' => $version->id,
        'code' => 'SEC-1',
        'title' => 'Penilaian Layanan',
        'sort_order' => 1,
    ]);
    $radioQuestion = SurveyQuestion::create([
        'survey_section_id' => $section->id,
        'code' => 'Q-1',
        'type' => 'radio',
        'label' => 'Apakah ujian dimulai tepat waktu?',
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);
    $optYes = SurveyOption::create([
        'survey_question_id' => $radioQuestion->id,
        'value' => 'option_1',
        'label' => 'Ya, Tepat Waktu',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $scaleQuestion = SurveyQuestion::create([
        'survey_section_id' => $section->id,
        'code' => 'Q-2',
        'type' => 'linear_scale',
        'label' => 'Nilai fasilitas ruang ujian',
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 2,
        'config' => ['scale_min' => 1, 'scale_max' => 4],
    ]);

    $peserta = User::create([
        'name' => 'Andi Pratama',
        'email' => 'andi@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $peserta->forceFill(['terms_accepted_at' => now()])->save();
    $peserta->assignRole('peserta');
    rosterParticipant($session, $peserta);

    // Mencoba mengirim nama pengawas di luar dropdown yang diatur pengelola harus ditolak
    $this->actingAs($peserta)->post(route('portal.program.submit', $session), [
        'respondent_name' => 'Andi Pratama',
        'institution' => 'Dinas Kesehatan Jabar',
        'main_proctor_name' => 'Pengawas Ketik Manual Salah',
        'has_issue' => '0',
        'answers' => [
            $radioQuestion->id => (string) $optYes->id,
            $scaleQuestion->id => '4',
        ],
    ])->assertSessionHasErrors(['main_proctor_name']);

    $submitResponse = $this->actingAs($peserta)->post(route('portal.program.submit', $session), [
        'respondent_name' => 'Andi Pratama',
        'respondent_email' => 'manipulasi@example.com',
        'assessment_date' => '1999-01-01',
        'identity_number' => '199501012020121001',
        'institution' => 'Dinas Kesehatan Jabar',
        'location' => 'Lokasi Manipulasi',
        'execution_label' => 'Pelaksana Manipulasi',
        'main_proctor_name' => 'Pengawas Hendra',
        'age_group' => '21 - 30 Tahun',
        'occupation' => 'PNS',
        'education' => 'D4 / S1',
        'has_issue' => '1',
        'issue_handler_name' => 'Tim Teknis TUK Jabar',
        'issue_description' => 'Komputer sempat restart namun langsung teratasi.',
        'answers' => [
            $radioQuestion->id => (string) $optYes->id,
            $scaleQuestion->id => '4',
        ],
    ]);

    $submitResponse->assertRedirect(route('home', ['tab' => 'riwayat']));

    $submission = SurveySubmission::where('user_id', $peserta->id)->firstOrFail();
    expect($submission->respondent_type)->toBe('peserta')
        ->and($submission->respondent_email)->toBe('andi@example.com')
        ->and($submission->location)->toBe('Aula BKD Bandung')
        ->and($submission->execution_label)->toBe('BKD Provinsi Jawa Barat')
        ->and($submission->main_proctor_name)->toBe('Pengawas Hendra')
        ->and($submission->identity_number)->toBe('199501012020121001')
        ->and($submission->institution)->toBe('Dinas Kesehatan Jabar')
        ->and($submission->has_issue)->toBeTrue()
        ->and($submission->answers)->toHaveCount(2)
        ->and($submission->issue)->not->toBeNull()
        ->and($submission->issue->issue_handler_name)->toBeNull()
        ->and($submission->issue->issue_description)->toContain('Komputer sempat restart');

    // Sekarang Pengawas mengisi kuesioner sekaligus verifikasi jumlah peserta hadir
    $pengawas = User::create([
        'name' => 'Hendra Pengawas',
        'email' => 'hendra@example.com',
        'password' => 'password123',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $pengawas->forceFill(['terms_accepted_at' => now()])->save();
    $pengawas->assignRole('pengawas');
    $session->assignStaff('pengawas', [$pengawas->id]);

    $pengawasVersion = app(SurveySubmissionService::class)->resolveOrCreateFormVersion($session, 'pengawas');
    $pengawasAnswers = [];
    foreach ($pengawasVersion->sections->flatMap->questions as $q) {
        $pengawasAnswers[$q->id] = $q->type === 'radio'
            ? (string) $q->options->first()->id
            : '4';
    }

    $this->actingAs($pengawas)->post(route('portal.program.submit', $session), [
        'respondent_name' => 'Hendra Pengawas',
        'respondent_email' => 'hendra@example.com',
        'assessment_date' => '2026-10-21',
        'institution' => 'LKPP',
        'present_participants' => 24,
        'is_attendance_matched' => '0',
        'attendance_notes' => '1 peserta izin sakit',
        'has_issue' => '0',
        'answers' => $pengawasAnswers,
    ])->assertRedirect(route('home', ['tab' => 'riwayat']));

    $session->refresh();
    expect($session->present_participants)->toBe(24)
        ->and($session->is_attendance_matched)->toBeFalse()
        ->and($session->attendance_notes)->toBe('1 peserta izin sakit')
        ->and($session->attendance_recorded_by)->toBe($pengawas->id);
});

test('online session separates pengawas breakoutroom and tim kendala, and registration assigns peserta role automatically', function (): void {
    $this->withSession(['auth_email' => 'rizky.baru@example.com', 'auth_email_verified' => 'rizky.baru@example.com'])->post(route('portal.register.store'), [
        'name' => 'Rizky Peserta Baru',
        'email' => 'rizky.baru@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms' => '1',
    ])->assertRedirect(route('home'));

    $user = User::where('email', 'rizky.baru@example.com')->firstOrFail();
    expect($user->hasRole('peserta'))->toBeTrue()
        ->and($user->hasRole('pelaksana'))->toBeFalse()
        ->and($user->hasRole('pengawas'))->toBeFalse();

    $onlineSession = createOpenAssessmentSession([
        'name' => 'Ujian Khusus Daring Kemendagri',
        'delivery_mode' => 'online',
        'metadata' => [
            'proctors' => ['BreakoutRoom 1 - Dani'],
            'issue_handlers' => ['Tim Kendala 1 - Fajar', 'Tim Kendala 2 - Sinta'],
        ],
    ]);

    expect($onlineSession->availableProctorOptions())->toBe(['BreakoutRoom 1 - Dani'])
        ->and($onlineSession->availableIssueHandlerOptions())->toBe(['Tim Kendala 1 - Fajar', 'Tim Kendala 2 - Sinta']);

    rosterParticipant($onlineSession, $user);

    $openView = $this->actingAs($user)->get(route('portal.program.open', $onlineSession));
    $openView->assertOk()
        ->assertSee('Template Kuesioner Peserta Ujian Online (Daring) Level 1')
        ->assertSee('Siapa Tim / Petugas yang Menangani Kendala?');

    expect(route('admin.survey-forms.store'))->toContain('/admin/survey-forms/custom-store');
});

test('survey form template supports draft vs published versioning, diff review, edit reason, and smart publish button visibility', function (): void {
    $admin = User::create([
        'name' => 'Pengelola KUK',
        'email' => 'pengelola.kuk@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $admin->forceFill(['terms_accepted_at' => now()])->save();
    $admin->assignRole('super_admin');
    $admin->givePermissionTo(
        Permission::findOrCreate('Create:SurveyForm', 'web'),
        Permission::findOrCreate('Update:SurveyForm', 'web'),
    );

    // 1. Buat Template Kuesioner baru -> otomatis tersimpan sebagai Draf Versi #1
    $initialPayload = [[
        'title' => 'Evaluasi Pelaksanaan',
        'description' => 'Bagian utama evaluasi.',
        'questions' => [
            ['label' => 'Pertanyaan A: Apakah materi jelas?', 'type' => 'radio', 'is_required' => true, 'options' => [['label' => 'Ya'], ['label' => 'Tidak']]],
            ['label' => 'Pertanyaan B: Nilai kerapihan ruang ujian', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4]],
        ],
    ]];

    $this->actingAs($admin)->post(route('admin.survey-forms.store'), [
        'name' => 'Template Evaluasi Peserta',
        'audience' => 'peserta',
        'description' => 'Template standar peserta.',
        'sections' => json_encode($initialPayload, JSON_THROW_ON_ERROR),
    ])->assertRedirect();

    $form = SurveyForm::where('name', 'Template Evaluasi Peserta')->firstOrFail();
    $v1 = $form->versions()->orderByDesc('version')->firstOrFail();

    expect($v1->version)->toBe(1)
        ->and($v1->status)->toBe('draft');

    Gate::before(fn (): bool => true);

    // Saat masih Draf, tombol Publikasikan harus tampil; setelah dipublikasikan, tombol Publikasikan langsung hilang!
    Livewire::actingAs($admin)
        ->test(EditSurveyForm::class, ['record' => $form])
        ->assertActionVisible('publishForm')
        ->callAction('publishForm', [
            'change_summary' => 'Publikasi perdana standar evaluasi peserta.',
        ])
        ->assertHasNoActionErrors()
        ->assertActionHidden('publishForm');

    $v1->refresh();
    expect($v1->status)->toBe('published')
        ->and($v1->published_by)->toBe($admin->id)
        ->and($v1->change_summary)->toBe('Publikasi perdana standar evaluasi peserta.');

    // 2. Pengelola mengedit template (mengubah Pertanyaan A, menghapus Pertanyaan B, menambah Pertanyaan C)
    $loadedSections = SurveyFormBuilder::loadSections($form->fresh());
    $questionA = $loadedSections[0]['questions'][0];
    $questionA['label'] = 'Pertanyaan A (Revisi): Apakah instruksi pengawas sangat jelas?';

    $updatedPayload = [[
        'id' => $loadedSections[0]['id'],
        'code' => $loadedSections[0]['code'],
        'title' => 'Evaluasi Pelaksanaan',
        'description' => 'Bagian utama evaluasi.',
        'questions' => [
            $questionA,
            ['label' => 'Pertanyaan C Baru: Berikan saran perbaikan pelaksanaan', 'type' => 'textarea', 'is_required' => false],
        ],
    ]];

    $this->actingAs($admin)->put(route('admin.survey-forms.update', ['surveyForm' => $form]), [
        'name' => 'Template Evaluasi Peserta',
        'audience' => 'peserta',
        'description' => 'Template standar peserta.',
        'sections' => json_encode($updatedPayload, JSON_THROW_ON_ERROR),
    ])->assertRedirect();

    $form->refresh();
    $v2 = $form->versions()->orderByDesc('version')->firstOrFail();

    // Selama belum dipublikasikan, tersimpan di Draf Versi #2 dan Versi #1 tetap tayang (published)!
    expect($v2->version)->toBe(2)
        ->and($v2->status)->toBe('draft')
        ->and($v1->fresh()->status)->toBe('published');

    // Cek akurasi diff review penambahan (+1), pengurangan (-1), dan perubahan (~1)
    $diff = SurveyFormBuilder::compareVersions($v1->fresh(), $v2);
    expect($diff['counts']['added_questions'])->toBe(1)
        ->and($diff['counts']['removed_questions'])->toBe(1)
        ->and($diff['counts']['modified_questions'])->toBe(1)
        ->and($diff['added_questions'][0]['label'])->toContain('Pertanyaan C Baru')
        ->and($diff['removed_questions'][0]['label'])->toContain('Pertanyaan B')
        ->and($diff['modified_questions'][0]['label'])->toContain('Pertanyaan A (Revisi)');

    // 3. Karena ada Draf Versi #2, tombol Publikasikan muncul kembali; saat dipublikasikan dengan alasan edit, tombol hilang lagi
    Livewire::actingAs($admin)
        ->test(EditSurveyForm::class, ['record' => $form->fresh()])
        ->assertActionVisible('publishForm')
        ->callAction('publishForm', [
            'change_summary' => 'Menambahkan kolom saran terbuka, memperjelas redaksi Pertanyaan A, dan menghapus Pertanyaan B.',
        ])
        ->assertHasNoActionErrors()
        ->assertActionHidden('publishForm');

    expect($v2->fresh()->status)->toBe('published')
        ->and($v2->fresh()->change_summary)->toContain('Menambahkan kolom saran terbuka')
        ->and($v1->fresh()->status)->toBe('archived');

    $history = SurveyFormBuilder::versionHistory($form->fresh());
    expect($history)->toHaveCount(2)
        ->and($history[0]['version'])->toBe(2)
        ->and($history[0]['status'])->toBe('published')
        ->and($history[1]['version'])->toBe(1)
        ->and($history[1]['status'])->toBe('archived');
});
