<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\IpsPbjReport;
use App\Models\SurveyAnswer;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\IpsPbjAnalytics;
use App\Services\IpsPbjTrend;
use App\Support\IpsPbjPeriod;
use App\Support\LevelOneClusterCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * Template Level 1 dengan butir berkluster. Setiap butir: [kode butir, kode kluster, tipe, jawaban diharapkan|null].
 *
 * @param  list<array{0: string, 1: string, 2: string, 3: string|null}>  $items
 * @return array{version: SurveyFormVersion, questions: array<string, SurveyQuestion>}
 */
function ipsTemplate(string $audience, string $schemeCode, array $items): array
{
    $scheme = SurveyClusterScheme::query()->where('code', $schemeCode)->with('clusters')->sole();
    $form = SurveyForm::create(['code' => 'FRM-IPS-'.$audience, 'name' => 'IPS '.$audience, 'audience' => $audience, 'is_active' => true, 'survey_cluster_scheme_id' => $scheme->id]);
    $version = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now()]);
    $section = SurveySection::create(['survey_form_version_id' => $version->id, 'code' => 'SEC-1', 'title' => 'Penilaian', 'sort_order' => 1]);

    $questions = [];
    foreach ($items as $position => [$itemCode, $clusterCode, $type, $expected]) {
        $questions[$itemCode] = SurveyQuestion::create([
            'survey_section_id' => $section->id,
            'survey_cluster_id' => $scheme->clusters->firstWhere('code', $clusterCode)->id,
            'code' => 'Q-'.$itemCode,
            'type' => $type,
            'label' => 'Butir '.$itemCode,
            'is_required' => true,
            'is_active' => true,
            'sort_order' => $position + 1,
            'config' => array_filter([
                'scale_min' => 1,
                'scale_max' => $schemeCode === 'level_1_peserta' ? 4 : 5,
                SurveyCluster::CONFIG_ITEM => $itemCode,
                SurveyCluster::CONFIG_SCORING => $expected === null ? SurveyCluster::SCORING_SCALE : SurveyCluster::SCORING_YES_NO,
                SurveyCluster::CONFIG_EXPECTED => $expected,
            ]),
        ]);
    }

    return compact('version', 'questions');
}

/**
 * @param  array<string, SurveyQuestion>  $questions
 * @param  array<string, int|string>  $answers  kode butir => skor atau teks jawaban
 */
function ipsSubmit(SurveyFormVersion $version, array $questions, string $audience, array $answers, string $date): void
{
    $submission = SurveySubmission::create([
        'survey_form_version_id' => $version->id,
        'respondent_type' => $audience,
        'respondent_name' => 'Responden IPS',
        'assessment_date' => $date,
        'status' => 'submitted',
        'completion_percentage' => 100,
        'submitted_at' => $date.' 10:00:00',
    ]);

    foreach ($answers as $itemCode => $value) {
        SurveyAnswer::create([
            'survey_submission_id' => $submission->id,
            'survey_question_id' => $questions[$itemCode]->id,
            is_int($value) ? 'value_number' : 'value_text' => $value,
        ]);
    }
}

function seedPukForIps(string $date = '2026-11-10'): void
{
    ['version' => $version, 'questions' => $questions] = ipsTemplate('pelaksana', 'level_1_pelaksana', [
        ['1', 'pengawas', 'linear_scale', null],
        ['8', 'tata_kelola', 'linear_scale', null],
        ['13', 'sistem', 'linear_scale', null],
    ]);

    ipsSubmit($version, $questions, 'pelaksana', ['1' => 5, '8' => 4, '13' => 3], $date);
    ipsSubmit($version, $questions, 'pelaksana', ['1' => 4, '8' => 4, '13' => 3], $date);
}

test('IPS PBJ is calculated only from respondent groups that have data and names the missing groups', function (): void {
    seedPukForIps();

    $ips = (new IpsPbjAnalytics)->build();
    $puk = collect($ips['parties'])->firstWhere('audience', 'pelaksana');

    expect(array_column($puk['elements'], 'value'))->toBe([90.0, 80.0, 60.0])
        ->and($puk['value'])->toBe(76.7)
        ->and($ips['value'])->toBe(76.7)
        ->and($ips['counted_labels'])->toBe(['PUK (Penyelenggara)'])
        ->and($ips['missing_labels'])->toBe(['Peserta', 'Pengawas'])
        ->and(collect($ips['parties'])->firstWhere('audience', 'peserta')['status'])->toBe('no_data');
});

test('the Pengawas element uses every Pelaksana Uji Kompetensi item and leaves out the Level-1 item', function (): void {
    ['version' => $version, 'questions' => $questions] = ipsTemplate('pengawas', 'level_1_pengawas', [
        ['1', 'pelaksana', 'radio', 'ya'],
        ['5', 'pelaksana', 'radio', 'tidak'],
        ['8', 'level_1', 'radio', 'tidak'],
    ]);
    ipsSubmit($version, $questions, 'pengawas', ['1' => 'Ya', '5' => 'Ya', '8' => 'Ya'], '2026-11-10');
    ipsSubmit($version, $questions, 'pengawas', ['1' => 'Ya', '5' => 'Tidak', '8' => 'Ya'], '2026-11-10');

    $pengawas = collect((new IpsPbjAnalytics)->build()['parties'])->firstWhere('audience', 'pengawas');

    expect($pengawas['elements'])->toBe([['label' => 'Kinerja Pelaksana Uji Kompetensi', 'value' => 75.0, 'item_count' => 2]])
        ->and($pengawas['value'])->toBe(75.0);
});

test('the Peserta elements follow the questionnaire aspects without the failed participant aspect or the pass question', function (): void {
    ['version' => $version, 'questions' => $questions] = ipsTemplate('peserta', 'level_1_peserta', [
        ['A1', 'sistem', 'radio', 'ya'],
        ['D4', 'level_1', 'radio', 'ya'],
        ['E1', 'materi', 'linear_scale', null],
        ['F1', 'materi', 'linear_scale', null],
    ]);
    ipsSubmit($version, $questions, 'peserta', ['A1' => 'Ya', 'D4' => 'Tidak', 'E1' => 1, 'F1' => 3], '2026-11-10');

    $peserta = collect((new IpsPbjAnalytics)->build()['parties'])->firstWhere('audience', 'peserta');
    $elements = collect($peserta['elements'])->pluck('value', 'label');

    expect($elements->keys()->all())->not->toContain('Penilaian terhadap Peserta yang Tidak Lulus Ujian')
        ->and($elements['Penilaian terhadap Pendaftaran Ujian'])->toBe(100.0)
        ->and($elements['Penilaian terhadap Sarana dan Prasarana Ujian'])->toBeNull()
        ->and($elements['Penilaian terhadap Materi Uji Kompetensi'])->toBe(75.0)
        ->and($peserta['value'])->toBe(87.5);
});

test('the IPS page shows the selected month next to the cumulative value', function (): void {
    Role::findOrCreate('admin', 'web');
    $admin = User::create(['name' => 'Admin IPS', 'email' => 'admin.ips@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);
    $admin->assignRole('admin');
    seedPukForIps('2026-11-10');

    expect(IpsPbjAnalytics::availableMonths())->toBe(['2026-11'])
        ->and((new IpsPbjAnalytics(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31')))->build()['value'])->toBeNull();

    Livewire::actingAs($admin)
        ->test(IpsPbjReport::class)
        ->assertSuccessful()
        ->assertSet('month', '2026-11')
        ->assertSee('Periode November 2026')
        ->assertSee('76,7')
        ->assertSee('belum ada data sehingga tidak dihitung');

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->assertSuccessful()
        ->assertSee('IPS PBJ Level 1')
        ->assertSee('76,7')
        ->assertSee(IpsPbjReport::getUrl(), false);
});

test('the IPS page calculates the period for combined quarters, a whole year, and a custom date range', function (): void {
    Role::findOrCreate('admin', 'web');
    $admin = User::create(['name' => 'Admin IPS Periode', 'email' => 'admin.ips.periode@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);
    $admin->assignRole('admin');
    seedPukForIps('2026-11-10');

    $page = Livewire::actingAs($admin)->test(IpsPbjReport::class)
        ->set('periodMode', 'quarter')
        ->assertSet('year', '2026')
        ->call('applyQuarterPreset', 3, 4)
        ->assertSee('Periode TW 3 + TW 4 2026');
    expect($page->instance()->resolvePeriod())
        ->from->toDateString()->toBe('2026-07-01')
        ->to->toDateString()->toBe('2026-12-31');

    $page->call('applyQuarterPreset', 1, 2)->assertSee('Periode TW 1 + TW 2 2026');
    expect($page->instance()->resolvePeriod())->to->toDateString()->toBe('2026-06-30');

    $page->set('quarterFrom', 4)->assertSet('quarterTo', 4);

    $page->set('periodMode', 'year')->assertSee('Periode Tahun 2026')->assertSee('76,7');

    $page->set('periodMode', 'custom')
        ->set('startDate', '2026-11-30')
        ->assertSee('Isi tanggal mulai dan tanggal akhir')
        ->set('endDate', '2026-11-01')
        ->assertSee('Periode 1 Nov 2026 – 30 Nov 2026');
    expect($page->instance()->resolvePeriod())
        ->from->toDateString()->toBe('2026-11-01')
        ->to->toDateString()->toBe('2026-11-30');
});

test('the IPS methodology is collapsed by default', function (): void {
    Role::findOrCreate('admin', 'web');
    $admin = User::create(['name' => 'Admin IPS Metode', 'email' => 'admin.ips.metode@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);
    $admin->assignRole('admin');

    Livewire::actingAs($admin)->test(IpsPbjReport::class)
        ->assertSeeHtml('<details class="section-accordion ips-method" wire:ignore.self>')
        ->assertSee('Cara menghitung IPS PBJ');
});

/**
 * Kuesioner PUK dengan satu butir skala 1–5, satu responden per tanggal.
 *
 * @param  array<string, int>  $scoresByDate
 */
function seedPukTrend(array $scoresByDate): void
{
    ['version' => $version, 'questions' => $questions] = ipsTemplate('pelaksana', 'level_1_pelaksana', [['8', 'tata_kelola', 'linear_scale', null]]);
    foreach ($scoresByDate as $date => $score) {
        ipsSubmit($version, $questions, 'pelaksana', ['8' => $score], $date);
    }
}

test('the comparison period keeps the same length across calendar boundaries', function (string $mode, string $from, string $to, string $previous, string $lastYear): void {
    $period = new IpsPbjPeriod($mode, Carbon::parse($from), Carbon::parse($to));
    $range = fn (IpsPbjPeriod $value): string => $value->from->toDateString().'/'.$value->to->toDateString();

    expect($range($period->previous()))->toBe($previous)
        ->and($range($period->sameLastYear()))->toBe($lastYear);
})->with([
    'month after a shorter month' => ['month', '2026-03-01', '2026-03-31', '2026-02-01/2026-02-28', '2025-03-01/2025-03-31'],
    'leap February' => ['month', '2028-02-01', '2028-02-29', '2028-01-01/2028-01-31', '2027-02-01/2027-02-28'],
    'combined quarters' => ['quarter', '2026-01-01', '2026-06-30', '2025-07-01/2025-12-31', '2025-01-01/2025-06-30'],
    'year' => ['year', '2026-01-01', '2026-12-31', '2025-01-01/2025-12-31', '2025-01-01/2025-12-31'],
    'partial date range' => ['custom', '2026-11-05', '2026-11-14', '2026-10-26/2026-11-04', '2025-11-05/2025-11-14'],
]);

test('a quarter range that crosses a year names both years', function (): void {
    expect((new IpsPbjPeriod('quarter', Carbon::parse('2025-10-01'), Carbon::parse('2026-03-31')))->label())->toBe('TW 4 2025 + TW 1 2026');
});

test('the trend compares periods, keeps gaps, and refreshes when new submissions arrive', function (): void {
    seedPukTrend(['2025-11-10' => 5, '2026-08-10' => 3, '2026-10-10' => 5, '2026-11-10' => 4]);
    $november = IpsPbjPeriod::month('2026-11');
    $current = (new IpsPbjAnalytics($november->from, $november->to))->build();
    $trend = new IpsPbjTrend(LevelOneClusterCatalog::LEVEL_CODE);

    expect(array_column($trend->periodSeries($november, $current), 'value'))->toBe([60.0, null, 100.0, 80.0])
        ->and($trend->comparePeriod($current, $november->previous())['change'])->toBe(['delta' => -20.0, 'direction' => 'down'])
        ->and($trend->comparePeriod($current, $november->sameLastYear())['change']['direction'])->toBe('down')
        ->and($trend->comparePeriod($current, IpsPbjPeriod::month('2026-08'))['change'])->toBe(['delta' => 20.0, 'direction' => 'up'])
        ->and($trend->comparePeriod($current, IpsPbjPeriod::month('2026-09'))['change'])->toBeNull();

    ipsSubmit(SurveyFormVersion::query()->sole(), ['8' => SurveyQuestion::query()->sole()], 'pelaksana', ['8' => 3], '2026-10-11');

    expect((new IpsPbjTrend(LevelOneClusterCatalog::LEVEL_CODE))->comparePeriod($current, $november->previous())['value'])->toBe(80.0);
});

test('the cumulative trend compares with the value before the latest month', function (): void {
    seedPukTrend(['2026-09-10' => 3, '2026-11-10' => 5]);

    $cumulative = (new IpsPbjTrend(LevelOneClusterCatalog::LEVEL_CODE))->cumulative((new IpsPbjAnalytics)->build());

    expect(array_column($cumulative['points'], 'value'))->toBe([60.0, 60.0, 80.0])
        ->and($cumulative['comparison']['change'])->toBe(['delta' => 20.0, 'direction' => 'up']);
});

test('the IPS page and dashboard show the change against the chosen comparison', function (): void {
    Role::findOrCreate('admin', 'web');
    $admin = User::create(['name' => 'Admin IPS Tren', 'email' => 'admin.ips.tren@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);
    $admin->assignRole('admin');
    seedPukTrend(['2025-11-10' => 3, '2026-10-10' => 5, '2026-11-10' => 4]);

    Livewire::actingAs($admin)->test(IpsPbjReport::class)
        ->assertSee('Perubahan vs Oktober 2026')
        ->assertSee('−20,0 poin')
        ->set('comparison', 'last_year')
        ->assertSee('Perubahan vs November 2025')
        ->assertSee('+20,0 poin')
        ->set('periodMode', 'year')
        ->assertSet('comparison', 'previous')
        ->assertSee('Perubahan vs Tahun 2025')
        ->set('comparison', 'tidak-valid')
        ->assertSet('comparison', 'previous');

    Livewire::actingAs($admin)->test(Dashboard::class)
        ->assertSee('vs bulan sebelumnya')
        ->assertSee('−20,0')
        ->assertSee('vs tahun lalu')
        ->assertSee('+20,0');
});

test('the drivers split the IPS change over elements and rank the largest cause first', function (): void {
    ['version' => $version, 'questions' => $questions] = ipsTemplate('pelaksana', 'level_1_pelaksana', [
        ['1', 'pengawas', 'linear_scale', null],
        ['2', 'pengawas', 'linear_scale', null],
        ['8', 'tata_kelola', 'linear_scale', null],
        ['13', 'sistem', 'linear_scale', null],
    ]);
    ipsSubmit($version, $questions, 'pelaksana', ['1' => 5, '2' => 5, '8' => 4, '13' => 5], '2026-10-10');
    ipsSubmit($version, $questions, 'pelaksana', ['1' => 4, '2' => 2, '8' => 5, '13' => 5], '2026-11-10');
    $build = fn (string $month): array => (new IpsPbjAnalytics(IpsPbjPeriod::month($month)->from, IpsPbjPeriod::month($month)->to))->build();
    $current = $build('2026-11');
    $baseline = $build('2026-10');

    $drivers = IpsPbjTrend::drivers($current, $baseline);

    expect($drivers['is_contribution'])->toBeTrue()
        ->and(array_column($drivers['elements'], 'baseline'))->toBe([100.0, 100.0, 80.0])
        ->and(array_map(fn (float $amount): float => round($amount, 2), array_column($drivers['elements'], 'amount')))->toBe([-13.33, 0.0, 6.67])
        ->and(array_sum(array_column($drivers['elements'], 'amount')))->toEqualWithDelta(IpsPbjTrend::change($current['value'], $baseline['value'])['delta'], 0.1)
        ->and(array_column($drivers['elements'][0]['items'], 'label'))->toBe(['2. Butir 2', '1. Butir 1'])
        ->and(array_column(array_column($drivers['elements'][0]['items'], 'change'), 'delta'))->toBe([-60.0, -20.0])
        ->and(IpsPbjTrend::drivers($current, null))->toBeNull();
});

test('the drivers show element changes instead of contributions when the counted elements differ', function (): void {
    ['version' => $version, 'questions' => $questions] = ipsTemplate('pelaksana', 'level_1_pelaksana', [
        ['8', 'tata_kelola', 'linear_scale', null],
        ['9', 'tata_kelola', 'linear_scale', null],
        ['13', 'sistem', 'linear_scale', null],
    ]);
    ipsSubmit($version, $questions, 'pelaksana', ['8' => 5], '2026-10-10');
    ipsSubmit($version, $questions, 'pelaksana', ['8' => 4, '9' => 4, '13' => 2], '2026-11-10');
    $build = fn (string $month): array => (new IpsPbjAnalytics(IpsPbjPeriod::month($month)->from, IpsPbjPeriod::month($month)->to))->build();

    $drivers = IpsPbjTrend::drivers($build('2026-11'), $build('2026-10'));

    expect($drivers['is_contribution'])->toBeFalse()
        ->and($drivers['elements'])->toHaveCount(1)
        ->and($drivers['elements'][0])->amount->toBe(-20.0)->unmatched_items->toBe(1);
});

test('the IPS page explains the change only when the comparison period has data', function (): void {
    Role::findOrCreate('admin', 'web');
    $admin = User::create(['name' => 'Admin IPS Penyebab', 'email' => 'admin.ips.penyebab@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);
    $admin->assignRole('admin');
    seedPukTrend(['2026-10-10' => 5, '2026-11-10' => 4]);

    Livewire::actingAs($admin)->test(IpsPbjReport::class)
        ->assertSee('IPS turun 20,0 poin dari Oktober 2026')
        ->assertSee('Penyumbang terbesar')
        ->assertSee('8. Butir 8')
        ->set('comparison', 'last_year')
        ->assertDontSee('PENYEBAB PERUBAHAN');
});

test('whole months taken from the shared answers match a separate calculation', function (): void {
    seedPukTrend(['2026-08-10' => 3, '2026-10-01' => 2, '2026-10-30' => 5, '2026-11-10' => 4]);
    $trend = new IpsPbjTrend(LevelOneClusterCatalog::LEVEL_CODE);
    $october = IpsPbjPeriod::month('2026-10');

    foreach ([[null, null], [$october->from, $october->to], [null, $october->to], [$october->from->copy()->addDay(), $october->to]] as [$from, $to]) {
        expect($trend->build($from, $to))->toEqual((new IpsPbjAnalytics($from, $to))->build());
    }

    expect($trend->build($october->from, $october->to)['value'])->toBe(70.0);
});

test('the dashboard card includes a new submission after five minutes', function (): void {
    seedPukTrend(['2026-11-10' => 5]);
    expect(IpsPbjTrend::dashboardCard(LevelOneClusterCatalog::LEVEL_CODE)['value'])->toBe(100.0);

    ipsSubmit(SurveyFormVersion::query()->sole(), ['8' => SurveyQuestion::query()->sole()], 'pelaksana', ['8' => 3], '2026-11-11');
    expect(IpsPbjTrend::dashboardCard(LevelOneClusterCatalog::LEVEL_CODE)['value'])->toBe(100.0);

    $this->travel(6)->minutes();
    expect(IpsPbjTrend::dashboardCard(LevelOneClusterCatalog::LEVEL_CODE)['value'])->toBe(80.0);
});

test('the cached dashboard card of a level limited user is never shown to an admin', function (): void {
    seedPukTrend(['2026-11-10' => 5]);
    $user = fn (string $role): User => tap(
        User::create(['name' => $role, 'email' => $role.'@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]),
        fn (User $account) => $account->assignRole(Role::findOrCreate($role, 'web')),
    );

    $this->actingAs($user('pengelola'));
    expect(IpsPbjTrend::dashboardCard(LevelOneClusterCatalog::LEVEL_CODE)['value'])->toBeNull();

    $this->actingAs($user('admin'));
    expect(IpsPbjTrend::dashboardCard(LevelOneClusterCatalog::LEVEL_CODE)['value'])->toBe(100.0);
});
