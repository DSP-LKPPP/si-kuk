<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessionReports\Pages\ListAssessmentSessionReports;
use App\Filament\Resources\AssessmentSessions\Pages\ViewAssessmentSession;
use App\Models\AssessmentSession;
use App\Models\User;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    $this->session = AssessmentSession::create([
        'name' => 'Lembaga Contoh', 'exam_scheme' => 'TU01', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open',
        'starts_at' => '2026-12-05 08:00:00', 'ends_at' => '2026-12-05 11:00:00', 'registered_participants' => 4,
        'location_detail' => 'Ruang Contoh, Hotel Contoh',
    ]);
    $this->session->sessionMembers()->create([
        'role' => 'peserta', 'full_name' => 'Budi <b>Contoh</b>', 'identity_number' => '3300000000001234',
        'exam_number' => '1126', 'exam_score' => 82, 'exam_result' => 'LULUS', 'certificate_number' => '01-1-1226',
    ]);
});

function createReport(AssessmentSession $session): void
{
    $session->report()->create([
        'proctor_names' => 'Pengawas Contoh', 'location' => 'KAB. CONTOH', 'attended' => 3, 'passed' => 2, 'disqualified' => 0,
        'highest_score' => 83, 'lowest_score' => 31, 'pass_percentage' => 67, 'notes' => "1. Persiapan\n- Ujian <script>alert(1)</script> lancar",
    ]);
}

/**
 * @param  list<string>  $permissions
 */
function reportViewer(string $role, array $permissions = ['ViewAny:AssessmentSession', 'View:AssessmentSession']): User
{
    $user = UserFactory::new()->create(['account_status' => 'approved']);
    $role = Role::findOrCreate($role, 'web');
    $role->givePermissionTo(array_map(fn (string $name): Permission => Permission::findOrCreate($name, 'web'), $permissions));

    return $user->assignRole($role);
}

test('the report document shows the letterhead, the results and escaped notes', function (): void {
    createReport($this->session);

    $this->actingAs(reportViewer('super_admin'))
        ->get(route('admin.assessment-sessions.report-document', $this->session))
        ->assertOk()
        ->assertSeeInOrder([
            'images/logo-lkpp.png', 'Berita Acara Hasil Uji Kompetensi Level 1', 'Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah',
            'Lembaga Contoh', 'Ruang Contoh, Hotel Contoh', 'Pengawas Contoh', '3 / 75%', '1 / 25%', '83', '31', '66,7%',
            '1126', 'Budi &lt;b&gt;Contoh&lt;/b&gt;', '3300000000001234', '82', 'Lulus', '01-1-1226',
            '1. Persiapan', 'Ujian &lt;script&gt;alert(1)&lt;/script&gt; lancar',
        ], false);
});

test('participants who missed the exam are not counted as present', function (int $reported, string $attended, string $absent): void {
    createReport($this->session);
    $this->session->report->update(['attended' => $reported, 'lowest_score' => 0]);
    foreach ([['Hadir Dua', 60], ['Hadir Tiga', 46], ['Tidak Datang', null]] as [$name, $score]) {
        $this->session->sessionMembers()->create(['role' => 'peserta', 'full_name' => $name, 'exam_score' => $score, 'exam_result' => 'TIDAK LULUS']);
    }

    $this->actingAs(reportViewer('super_admin'))
        ->get(route('admin.assessment-sessions.report-document', $this->session))
        ->assertSeeInOrder(['Peserta Terdaftar', '4', 'Peserta Hadir', $attended, 'Peserta Tidak Hadir', $absent, 'Nilai Terendah', '46']);
})->with([
    'PPSDM menulis jumlah terdaftar' => [4, '3 / 75%', '1 / 25%'],
    'PPSDM menulis lebih dari yang terdaftar' => [5, '3 / 75%', '1 / 25%'],
    'PPSDM sudah benar' => [3, '3 / 75%', '1 / 25%'],
    'PPSDM mencatat lebih sedikit' => [2, '2 / 50%', '2 / 50%'],
]);

test('the document shows how many failed and counts a participant an admin marked as present', function (): void {
    createReport($this->session);
    $this->session->update(['registered_participants' => 12]);
    $this->session->report->update(['attended' => 12, 'passed' => 6, 'disqualified' => 0]);
    $this->session->sessionMembers()->create(['role' => 'peserta', 'full_name' => 'Ikut Ujian', 'exam_score' => 82, 'exam_result' => 'LULUS']);
    $absentee = $this->session->sessionMembers()->create(['role' => 'peserta', 'full_name' => 'Tidak Ujian', 'exam_result' => 'TIDAK LULUS']);
    $this->actingAs(reportViewer('super_admin'));
    $url = route('admin.assessment-sessions.report-document', $this->session);

    $this->get($url)->assertSeeInOrder(['Peserta Hadir', '11 / 91,7%', 'Peserta Tidak Hadir', '1 / 8,3%', 'Peserta Lulus', '6 / 54,5%', 'Peserta Tidak Lulus', '5 / 45,5%', 'Peserta Terdiskualifikasi', '0 / 0%']);

    $absentee->update(['attendance_status' => 'hadir']);
    $this->get($url)->assertSeeInOrder(['Peserta Hadir', '12 / 100%', 'Peserta Tidak Hadir', '0 / 0%', 'Peserta Tidak Lulus', '6 / 50%']);
});

test('every note line keeps its own numbering', function (): void {
    createReport($this->session);
    $lines = array_map(fn (int $number): string => "{$number}. Bagian {$number}", range(0, 39));
    $this->session->report->update(['notes' => implode("\n", [...$lines, 'C. Evaluasi', 'a) Rincian', '1. '.str_repeat('Catatan panjang ', 8).'selesai'])]);

    $this->actingAs(reportViewer('super_admin'))
        ->get(route('admin.assessment-sessions.report-document', $this->session))
        ->assertViewHas('noteLines', [
            ...array_map(fn (string $line): array => ['text' => $line, 'style' => 'heading'], $lines),
            ['text' => 'C. Evaluasi', 'style' => 'heading'],
            ['text' => 'a) Rincian', 'style' => 'subheading'],
            ['text' => '1. '.str_repeat('Catatan panjang ', 8).'selesai', 'style' => 'text'],
        ]);
});

test('identity numbers are masked for an admin who may not see them', function (): void {
    createReport($this->session);

    $this->actingAs(reportViewer('admin'))
        ->get(route('admin.assessment-sessions.report-document', $this->session))
        ->assertOk()
        ->assertSee('************1234')
        ->assertDontSee('3300000000001234');
});

test('the report document is closed to guests, participants and admins without permission', function (): void {
    createReport($this->session);
    $url = route('admin.assessment-sessions.report-document', $this->session);

    $this->get($url)->assertRedirect();
    $this->actingAs(reportViewer('admin', []))->get($url)->assertForbidden();
    $this->actingAs(reportViewer('peserta', []))->get($url)->assertRedirect();
});

test('an activity without a report has no document', function (): void {
    $this->actingAs(reportViewer('super_admin'));

    $this->get(route('admin.assessment-sessions.report-document', $this->session))->assertNotFound();
    Livewire::test(ViewAssessmentSession::class, ['record' => $this->session->id])->assertActionDisabled('document');
});

test('the document can be previewed from the activity and from the report list', function (): void {
    createReport($this->session);
    $this->actingAs(reportViewer('super_admin'));
    $url = route('admin.assessment-sessions.report-document', $this->session);

    Livewire::test(ViewAssessmentSession::class, ['record' => $this->session->id])
        ->mountAction('document')
        ->assertMountedActionModalSeeHtml($url);
    Livewire::test(ListAssessmentSessionReports::class)
        ->mountTableAction('document', $this->session->report)
        ->assertMountedActionModalSeeHtml($url);
});
