<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\IpsPbjReport;
use App\Filament\Pages\QuestionnaireReport;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\ReportCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-11-10 09:00:00');
    $form = SurveyForm::create(['code' => 'FRM-CACHE', 'name' => 'Cache', 'audience' => 'peserta', 'is_active' => true]);
    $this->version = SurveyFormVersion::create(['survey_form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now()]);
    $this->submit = fn () => SurveySubmission::create([
        'survey_form_version_id' => $this->version->id, 'respondent_type' => 'peserta', 'respondent_name' => 'Responden',
        'assessment_date' => '2026-11-10', 'status' => 'submitted', 'completion_percentage' => 100, 'submitted_at' => now(),
    ]);
    $this->calculations = 0;
    $this->read = function (int $freshMinutes = ReportCache::FRESH_MINUTES): int {
        return ReportCache::remember('uji', [], function (): int {
            $this->calculations++;

            return SurveySubmission::query()->count();
        }, $freshMinutes);
    };
});

test('a new submission appears after five minutes, with the time the data was taken', function (): void {
    expect(($this->read)())->toBe(0);

    $this->travel(4)->minutes();
    ($this->submit)();
    expect(($this->read)())->toBe(0)
        ->and(ReportCache::takenAt('uji')->format('H:i'))->toBe('09:00');

    $this->travel(1)->minutes();
    expect(($this->read)())->toBe(1)
        ->and(ReportCache::takenAt('uji')->format('H:i'))->toBe('09:05');
});

test('unchanged data is confirmed without a new calculation', function (): void {
    ($this->read)();
    $this->travel(6)->minutes();
    ($this->read)();

    expect($this->calculations)->toBe(1)
        ->and(ReportCache::takenAt('uji')->format('H:i'))->toBe('09:06');
});

test('fresh data can be required at once', function (): void {
    ($this->read)();
    $this->travel(1)->minutes();
    ($this->submit)();
    ReportCache::requireFresh();

    expect(($this->read)())->toBe(1);
});

test('results that must match the live table never lag behind', function (): void {
    ($this->read)(0);
    ($this->submit)();

    expect(($this->read)(0))->toBe(1);
});

test('a changed questionnaire setup applies at once', function (): void {
    ($this->read)();
    QuestionnaireLevel::query()->create(['code' => 'level_uji', 'name' => 'Level Uji', 'sort_order' => 99, 'is_active' => true]);
    ($this->read)();

    expect($this->calculations)->toBe(2);
});

test('visitors see the previous result while another request calculates', function (): void {
    ($this->read)();
    $this->travel(6)->minutes();
    ($this->submit)();
    $lock = Cache::lock('laporan:uji:'.md5((string) json_encode([[], null, app()->getLocale()])).':kunci', 60);
    expect($lock->get())->toBeTrue()
        ->and(($this->read)())->toBe(0)
        ->and(ReportCache::takenAt('uji')->format('H:i'))->toBe('09:00');

    $lock->release();
    expect(($this->read)())->toBe(1);
});

test('report pages show when the data was taken and can fetch the latest', function (string $page): void {
    $admin = User::create(['name' => 'Admin', 'email' => 'admin.cache@example.com', 'password' => 'Password123!', 'account_status' => 'approved', 'approved_at' => now()]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    ($this->submit)();

    $component = Livewire::actingAs($admin)->test($page)->assertOk()->assertSee('pukul 09.00 WIB')->assertSee('Perbarui data');
    $this->travel(2)->minutes();
    Livewire::actingAs($admin)->test($page)->assertSee('pukul 09.00 WIB');

    $component->call('refreshReportData')->assertOk();
    Livewire::actingAs($admin)->test($page)->assertSee('pukul 09.02 WIB');
})->with([Dashboard::class, IpsPbjReport::class, QuestionnaireReport::class]);
