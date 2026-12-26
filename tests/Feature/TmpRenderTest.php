<?php

use App\Models\AssessmentSession;
use App\Models\SupportTicket;
use App\Models\SurveyForm;
use App\Models\SurveySubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);
it('renders', function () {
    $out = getenv('RENDER_OUT');
    Role::findOrCreate('peserta', 'web');
    $mk = function ($n, $e) {
        $u = User::create(['name' => $n, 'email' => $e, 'password' => 'Password123!', 'account_status' => 'approved']);
        $u->forceFill(['terms_accepted_at' => now()])->save();
        $u->assignRole('peserta');

        return $u;
    };
    file_put_contents("$out/landing.html", $this->get('/')->getContent());
    $empty = $mk('Sari Kosong', 'sari@example.com');
    $u = $mk('Budi Santoso', 'budi@example.com');
    foreach (['beranda', 'survei', 'riwayat', 'bantuan'] as $t) {
        file_put_contents("$out/empty-$t.html", $this->actingAs($empty)->get(route('home', ['tab' => $t]))->assertOk()->getContent());
    }
    $names = ['Uji Kompetensi PBJ Level 1 Angkatan 12', 'Sertifikasi Pejabat Pembuat Komitmen Tipe B', 'Uji Kompetensi Kenaikan Jenjang Jabatan Fungsional PPBJ Wilayah Indonesia Timur', 'Pelatihan Kompetensi PPK', 'Ujian Sertifikasi Regional', 'Evaluasi Layanan Uji Kompetensi'];
    $off = ['+5 hours', '+2 days', '+5 days', '+9 days', '+20 days', null];
    $s = [];
    foreach ($names as $i => $n) {
        $x = AssessmentSession::create(['name' => $n, 'delivery_mode' => $i % 2 ? 'offline' : 'online', 'location' => $i % 2 ? 'Balai Diklat Makassar' : null, 'status' => 'open', 'starts_at' => now()->subDays(2), 'ends_at' => $off[$i] ? now()->modify($off[$i]) : null, 'description' => $i % 2 ? null : 'Sampaikan pengalaman Anda selama mengikuti kegiatan ini.']);
        $x->sessionMembers()->create(['user_id' => $u->id, 'full_name' => $u->name, 'role' => 'peserta']);
        $s[] = $x;
    }
    $v = SurveyForm::create(['code' => 'F-1', 'name' => 'Form', 'audience' => 'peserta', 'is_active' => true])->versions()->create(['version' => 1, 'status' => 'published']);
    foreach ([1, 3, 9, 40, 70, 75, 200, 420] as $k => $d) {
        $x = AssessmentSession::create(['name' => 'Kegiatan Terlaksana '.($k + 1).' Uji Kompetensi', 'delivery_mode' => $k % 2 ? 'offline' : 'online', 'status' => $k < 2 ? 'open' : 'closed', 'starts_at' => now()->subDays($d + 3), 'ends_at' => $k < 2 ? now()->addDays(3) : now()->subDays($d)]);
        $x->sessionMembers()->create(['user_id' => $u->id, 'full_name' => $u->name, 'role' => 'peserta']);
        SurveySubmission::create(['survey_form_version_id' => $v->id, 'assessment_session_id' => $x->id, 'user_id' => $u->id, 'respondent_type' => 'peserta', 'status' => 'submitted', 'started_at' => now()->subDays($d)->subMinutes(7 + $k), 'submitted_at' => now()->subDays($d)]);
    }
    SupportTicket::factory()->for($u)->create(['subject' => 'Tombol kirim tidak merespons', 'status' => 'in_progress']);
    SupportTicket::factory()->for($u)->create(['subject' => 'Usul pengingat tenggat', 'status' => 'resolved', 'admin_response' => 'Terima kasih, sudah kami tambahkan.']);
    foreach (['beranda', 'survei', 'riwayat', 'bantuan'] as $t) {
        file_put_contents("$out/$t.html", $this->actingAs($u)->get(route('home', ['tab' => $t]))->assertOk()->getContent());
    }
    expect(true)->toBeTrue();
});
