<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\SurveyForm;
use App\Models\SurveySubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-06-10 09:00:00');
    Role::findOrCreate('peserta', 'web');
    $this->participant = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
    ]);
    $this->participant->forceFill(['terms_accepted_at' => now()])->save();
    $this->participant->assignRole('peserta');

    $this->createSession = function (string $name, ?string $closesAt, bool $isRostered = true): AssessmentSession {
        $session = AssessmentSession::create([
            'name' => $name,
            'delivery_mode' => 'online',
            'status' => 'open',
            'starts_at' => now()->subDays(8),
            'ends_at' => $closesAt === null ? null : Carbon::parse($closesAt)->subDays(AssessmentSession::QUESTIONNAIRE_OPEN_DAYS_AFTER_EXAM),
        ]);

        if ($isRostered) {
            $session->sessionMembers()->create(['user_id' => $this->participant->id, 'full_name' => 'Budi Santoso', 'role' => 'peserta']);
        }

        return $session;
    };

    $this->submitFor = function (User $user, AssessmentSession $session, string $submittedAt): void {
        $form = SurveyForm::firstOrCreate(['code' => 'F-RIWAYAT'], ['name' => 'Form', 'audience' => 'peserta', 'is_active' => true]);

        SurveySubmission::create([
            'survey_form_version_id' => $form->versions()->firstOrCreate(['version' => 1], ['status' => 'published'])->id,
            'assessment_session_id' => $session->id,
            'user_id' => $user->id,
            'respondent_type' => 'peserta',
            'status' => 'submitted',
            'submitted_at' => $submittedAt,
        ]);
    };
});

it('puts the questionnaire with the nearest deadline first', function (): void {
    ($this->createSession)('Kegiatan Tanpa Tenggat', null);
    ($this->createSession)('Kegiatan Minggu Depan', '2026-06-16 17:00:00');
    ($this->createSession)('Kegiatan Besok', '2026-06-11 08:00:00');
    ($this->createSession)('Kegiatan Orang Lain', '2026-06-10 10:00:00', isRostered: false);

    $response = $this->actingAs($this->participant)->get(route('home'))->assertOk();

    expect($response->viewData('surveys')->pluck('name')->all())
        ->toBe(['Kegiatan Besok', 'Kegiatan Minggu Depan', 'Kegiatan Tanpa Tenggat']);

    $response->assertSee('Selamat pagi, Budi')
        ->assertSeeInOrder(['Tenggat terdekat', 'Kegiatan Besok', 'Perlu diisi'])
        ->assertDontSee('Kegiatan Orang Lain');
});

it('shows progress and the latest submissions', function (): void {
    ($this->createSession)('Kegiatan Belum Diisi', '2026-06-12 17:00:00');
    $completed = ($this->createSession)('Kegiatan Sudah Diisi', '2026-06-12 17:00:00');
    $version = SurveyForm::create(['code' => 'F-1', 'name' => 'Form', 'audience' => 'peserta', 'is_active' => true])
        ->versions()->create(['version' => 1, 'status' => 'published']);
    SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'assessment_session_id' => $completed->id,
        'user_id' => $this->participant->id,
        'respondent_type' => 'peserta',
        'status' => 'submitted',
        'submitted_at' => now()->subHour(),
    ]);

    $this->actingAs($this->participant)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('50 persen selesai')
        ->assertSee('1 dari 2 kegiatan aktif sudah diisi.')
        ->assertSeeInOrder(['Terakhir dikirim', 'Kegiatan Sudah Diisi']);
});

it('explains why the home tab is empty', function (): void {
    $this->actingAs($this->participant)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Belum ada kuesioner untuk Anda.')
        ->assertSee('Ujian belum muncul?');
});

it('summarizes the available questionnaires on the survey tab', function (): void {
    ($this->createSession)('Kegiatan Besok', '2026-06-11 08:00:00');
    ($this->createSession)('Kegiatan Bulan Depan', '2026-07-10 08:00:00');
    ($this->submitFor)($this->participant, ($this->createSession)('Kegiatan Selesai', '2026-06-11 08:00:00'), '2026-06-09 10:00:00');

    $this->actingAs($this->participant)
        ->get(route('home', ['tab' => 'survei']))
        ->assertOk()
        ->assertViewHas('availableCount', 2)
        ->assertViewHas('endingSoonCount', 1)
        ->assertSeeInOrder(['Kegiatan Besok', 'Kegiatan Bulan Depan'])
        ->assertDontSee('Kegiatan Selesai');
});

it('counts only the active questions of the form that will be opened', function (): void {
    $session = ($this->createSession)('Kegiatan Berformulir', '2026-06-12 17:00:00');
    $addForm = function (string $code, ?int $sessionId, int $activeQuestions) {
        $version = SurveyForm::create(['code' => $code, 'name' => "Peserta Online {$code}", 'audience' => 'peserta', 'is_active' => true, 'assessment_session_id' => $sessionId])
            ->versions()->create(['version' => 1, 'status' => 'published']);
        $section = $version->sections()->create(['code' => 'A', 'title' => 'Bagian A', 'sort_order' => 1]);

        foreach (range(1, $activeQuestions + 1) as $number) {
            $section->questions()->create(['code' => "Q{$number}", 'type' => 'text', 'label' => "Pertanyaan {$number}", 'sort_order' => $number, 'is_active' => $number <= $activeQuestions]);
        }

        return $version;
    };

    $addForm('TEMPLATE', null, 2);
    $openCount = fn () => $this->actingAs($this->participant)->get(route('home', ['tab' => 'survei']))->assertOk()->viewData('questionCounts');
    expect($openCount())->toBe([$session->id => 2]);

    $addForm('KHUSUS', $session->id, 3);
    expect($openCount())->toBe([$session->id => 3]);

    $linkedVersion = $addForm('TAUTAN', null, 4);
    $session->accessLinks()->create(['survey_form_version_id' => $linkedVersion->id, 'respondent_type' => 'peserta', 'label' => 'Tautan peserta', 'token_hash' => 'hash-uji', 'token_prefix' => 'uji', 'is_active' => true]);
    expect($openCount())->toBe([$session->id => 4]);
});

it('groups the participant own history by month with a receipt', function (): void {
    $otherUser = User::create(['name' => 'Peserta Lain', 'email' => 'lain@example.com', 'password' => 'Password123!']);
    ($this->submitFor)($this->participant, ($this->createSession)('Kegiatan Juni', null), '2026-06-09 10:00:00');
    ($this->submitFor)($this->participant, ($this->createSession)('Kegiatan Tahun Lalu', null), '2025-03-02 10:00:00');
    ($this->submitFor)($otherUser, ($this->createSession)('Kegiatan Orang Lain', null, isRostered: false), '2026-06-09 10:00:00');

    $response = $this->actingAs($this->participant)
        ->get(route('home', ['tab' => 'riwayat']))
        ->assertOk()
        ->assertSeeInOrder(['Juni 2026', 'Kegiatan Juni', 'kegiatan-juni', 'Maret 2025', 'Kegiatan Tahun Lalu'])
        ->assertDontSee('Kegiatan Orang Lain');

    $activity = $response->viewData('monthlyActivity');
    expect($activity)->toHaveCount(12)
        ->and($activity[0]['month']->format('Y-m'))->toBe('2025-07')
        ->and($activity[11]['month']->format('Y-m'))->toBe('2026-06')
        ->and(array_column($activity, 'count'))->toBe([0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1]);
});

it('splits a long survey list into pages', function (): void {
    foreach (range(1, 13) as $number) {
        ($this->createSession)("Kegiatan Nomor {$number}", '2026-06-20 08:00:00');
    }

    $this->actingAs($this->participant)
        ->get(route('home', ['tab' => 'survei']))
        ->assertOk()
        ->assertSee('Halaman 1 dari 2')
        ->assertSee('tab=survei&amp;page=2', false);
});
