<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessions\Pages\ListAssessmentSessions;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('assessment date filters update the session list and each exam scheme tab badge', function (): void {
    $this->travelTo('2026-01-03 12:00:00');

    $type = QuestionnaireType::query()->create([
        'code' => 'assessment-date-filter-type',
        'name' => 'Jenis Ujian Rentang Tanggal',
        'is_active' => true,
    ]);
    $levelOne = QuestionnaireLevel::query()->create([
        'code' => 'assessment-date-filter-level-one',
        'name' => 'Level 1',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $levelTwo = QuestionnaireLevel::query()->create([
        'code' => 'assessment-date-filter-level-two',
        'name' => 'Level 2',
        'sort_order' => 2,
        'is_active' => true,
    ]);

    $admin = User::query()->create([
        'name' => 'Admin Filter Sesi',
        'email' => 'assessment-date-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:AssessmentSession',
        'guard_name' => 'web',
    ]));

    $createSession = function (
        QuestionnaireLevel $level,
        string $name,
        string $deliveryMode,
        ?string $startsAt,
        array $metadata = [],
    ) use ($type): AssessmentSession {
        return AssessmentSession::query()->create([
            'questionnaire_type_id' => $type->id,
            'questionnaire_level_id' => $level->id,
            'name' => $name,
            'delivery_mode' => $deliveryMode,
            'exam_scheme' => $level->sort_order === 1 ? 'TU01' : 'SK10',
            'status' => 'open',
            'starts_at' => $startsAt,
            'metadata' => $metadata,
        ]);
    };

    $beforeRange = $createSession($levelOne, 'Sesi Sebelum Rentang', 'tuk_mandiri', '2026-01-01 09:00:00');
    $startBoundary = $createSession($levelOne, 'Sesi Batas Awal', 'tuk_sewaktu_tersebar', '2026-01-02 00:00:00');
    $outsideAfterRange = $createSession($levelOne, 'Sesi Setelah Rentang', 'tuk_sewaktu_tersebar', '2026-01-04 00:00:00');
    $endBoundary = $createSession($levelTwo, 'Sesi Batas Akhir', 'tuk_mandiri', '2026-01-03 23:59:59');
    $legacyDateInRange = $createSession($levelTwo, 'Sesi Tanggal Metadata', 'tuk_sewaktu_tersebar', null, [
        'assessment_date' => '2026-01-03',
    ]);
    $legacyDateOutsideRange = $createSession($levelTwo, 'Sesi Metadata Di Luar Rentang', 'tuk_sewaktu_tersebar', null, [
        'assessment_date' => '2026-01-05',
    ]);

    $page = Livewire::actingAs($admin)->test(ListAssessmentSessions::class);

    $page
        ->assertOk()
        ->filterTable('assessment_date', [
            'from' => '2026-01-02',
            'until' => '2026-01-03',
        ])
        ->assertSeeText('Data Pelaksana Ujian · Hasil Filter')
        ->assertCanSeeTableRecords([$startBoundary, $endBoundary, $legacyDateInRange])
        ->assertCanNotSeeTableRecords([$beforeRange, $outsideAfterRange, $legacyDateOutsideRange]);

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(2);
    expect($page->instance()->getContextualTableDescription())->toContain('Tanggal Pelaksanaan:');

    $getTabBadges = fn (): array => collect($page->instance()->getCachedTabs())
        ->map(fn ($tab): ?string => $tab->getBadge())
        ->all();

    $tabBadges = $getTabBadges();

    expect($tabBadges['all'])->toBe('3')
        ->and($tabBadges['skema-TU01'])->toBe('1')
        ->and($tabBadges['skema-SK10'])->toBe('2');

    $page
        ->filterTable('delivery_mode', 'tuk_sewaktu_tersebar')
        ->assertCanSeeTableRecords([$startBoundary, $legacyDateInRange])
        ->assertCanNotSeeTableRecords([$beforeRange, $endBoundary, $outsideAfterRange, $legacyDateOutsideRange]);

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(3);

    $tabBadges = $getTabBadges();

    expect($tabBadges['all'])->toBe('2')
        ->and($tabBadges['skema-TU01'])->toBe('1')
        ->and($tabBadges['skema-SK10'])->toBe('1');

    $page
        ->set('activeTab', 'skema-SK10')
        ->assertCanSeeTableRecords([$legacyDateInRange])
        ->assertCanNotSeeTableRecords([$beforeRange, $startBoundary, $endBoundary]);

    $tabBadges = $getTabBadges();

    expect($tabBadges['all'])->toBe('2')
        ->and($tabBadges['skema-TU01'])->toBe('1')
        ->and($tabBadges['skema-SK10'])->toBe('1');

    $startDateOnlyPage = Livewire::actingAs($admin)
        ->test(ListAssessmentSessions::class)
        ->filterTable('assessment_date', [
            'from' => '2026-01-02',
        ])
        ->assertCanSeeTableRecords([$startBoundary, $endBoundary, $legacyDateInRange])
        ->assertCanNotSeeTableRecords([$beforeRange, $outsideAfterRange, $legacyDateOutsideRange]);

    expect($startDateOnlyPage->instance()->getTable()->getActiveFiltersCount())->toBe(1)
        ->and($startDateOnlyPage->instance()->getContextualTableDescription())->toContain('– hari ini');

    $endDateOnlyPage = Livewire::actingAs($admin)
        ->test(ListAssessmentSessions::class)
        ->filterTable('assessment_date', [
            'until' => '2026-01-03',
        ])
        ->assertCanSeeTableRecords([
            $beforeRange,
            $startBoundary,
            $endBoundary,
            $legacyDateInRange,
        ])
        ->assertCanNotSeeTableRecords([$outsideAfterRange, $legacyDateOutsideRange]);

    expect($endDateOnlyPage->instance()->getTable()->getActiveFiltersCount())->toBe(1)
        ->and($endDateOnlyPage->instance()->getContextualTableDescription())->toContain('Tanggal Pelaksanaan hingga');
});

test('the top tabs follow the exam schemes and separate sessions without a scheme', function (): void {
    $type = QuestionnaireType::query()->create(['code' => 'tipe', 'name' => 'Tipe', 'is_active' => true]);
    $level = QuestionnaireLevel::query()->create(['code' => 'level', 'name' => 'Level', 'sort_order' => 1, 'is_active' => true]);
    $admin = User::query()->create(['name' => 'Admin', 'email' => 'admin-skema@example.test', 'password' => 'password', 'account_status' => 'approved']);
    $admin->givePermissionTo(Permission::query()->create(['name' => 'ViewAny:AssessmentSession', 'guard_name' => 'web']));
    $createSession = fn (?string $scheme): AssessmentSession => AssessmentSession::query()->create([
        'questionnaire_type_id' => $type->id, 'questionnaire_level_id' => $level->id, 'name' => 'Sesi '.$scheme,
        'delivery_mode' => 'tuk_mandiri', 'status' => 'open', 'exam_scheme' => $scheme,
    ]);
    $ppk = $createSession('SK10');
    $ppkTipeC = $createSession('SK12');
    $labels = fn ($page): array => collect($page->instance()->getCachedTabs())->map(fn ($tab): string => $tab->getLabel())->values()->all();
    $schemeLabels = ['Semua', 'Level 1', 'Pengelola PBJ Muda', 'Pengelola PBJ Madya', 'Okupasi Pokja', 'PPK', 'Pejabat Pengadaan', 'PPK Tipe C'];

    $page = Livewire::actingAs($admin)->test(ListAssessmentSessions::class)
        ->set('activeTab', 'skema-SK10')
        ->assertCanSeeTableRecords([$ppk])
        ->assertCanNotSeeTableRecords([$ppkTipeC])
        ->assertSeeText('Data Pelaksana Ujian · PPK');
    expect($labels($page))->toBe($schemeLabels);

    $manual = $createSession(null);
    $page = Livewire::actingAs($admin)->test(ListAssessmentSessions::class)
        ->set('activeTab', 'tanpa-skema')
        ->assertCanSeeTableRecords([$manual])
        ->assertCanNotSeeTableRecords([$ppk, $ppkTipeC]);
    expect($labels($page))->toBe([...$schemeLabels, 'Belum ditentukan'])
        ->and($page->instance()->getCachedTabs()['tanpa-skema']->getBadge())->toBe('1');
});
