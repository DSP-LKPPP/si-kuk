<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\SurveyForm;
use App\Models\SurveySubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    $this->createSession = function (string $name, ?string $endsAt, bool $isRostered = true): AssessmentSession {
        $session = AssessmentSession::create([
            'name' => $name,
            'delivery_mode' => 'online',
            'status' => 'open',
            'starts_at' => now()->subDay(),
            'ends_at' => $endsAt,
        ]);

        if ($isRostered) {
            $session->sessionMembers()->create(['user_id' => $this->participant->id, 'full_name' => 'Budi Santoso', 'role' => 'peserta']);
        }

        return $session;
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
        ->assertSee('Laporkan kendala');
});
