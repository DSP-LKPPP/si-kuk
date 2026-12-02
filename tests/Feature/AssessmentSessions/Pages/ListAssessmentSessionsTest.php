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

test('assessment date filters update the session list and each level tab badge', function (): void {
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
            'status' => 'open',
            'starts_at' => $startsAt,
            'metadata' => $metadata,
        ]);
    };

    $beforeRange = $createSession($levelOne, 'Sesi Sebelum Rentang', 'ujian_daerah', '2026-01-01 09:00:00');
    $startBoundary = $createSession($levelOne, 'Sesi Batas Awal', 'online', '2026-01-02 00:00:00');
    $outsideAfterRange = $createSession($levelOne, 'Sesi Setelah Rentang', 'online', '2026-01-04 00:00:00');
    $endBoundary = $createSession($levelTwo, 'Sesi Batas Akhir', 'ujian_daerah', '2026-01-03 23:59:59');
    $legacyDateInRange = $createSession($levelTwo, 'Sesi Tanggal Metadata', 'online', null, [
        'assessment_date' => '2026-01-03',
    ]);
    $legacyDateOutsideRange = $createSession($levelTwo, 'Sesi Metadata Di Luar Rentang', 'online', null, [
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
        ->and($tabBadges['level-'.$levelOne->id])->toBe('1')
        ->and($tabBadges['level-'.$levelTwo->id])->toBe('2');

    $page
        ->filterTable('delivery_mode', 'online')
        ->assertCanSeeTableRecords([$startBoundary, $legacyDateInRange])
        ->assertCanNotSeeTableRecords([$beforeRange, $endBoundary, $outsideAfterRange, $legacyDateOutsideRange]);

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(3);

    $tabBadges = $getTabBadges();

    expect($tabBadges['all'])->toBe('2')
        ->and($tabBadges['level-'.$levelOne->id])->toBe('1')
        ->and($tabBadges['level-'.$levelTwo->id])->toBe('1');

    $page
        ->set('activeTab', 'level-'.$levelTwo->id)
        ->assertCanSeeTableRecords([$legacyDateInRange])
        ->assertCanNotSeeTableRecords([$beforeRange, $startBoundary, $endBoundary]);

    $tabBadges = $getTabBadges();

    expect($tabBadges['all'])->toBe('2')
        ->and($tabBadges['level-'.$levelOne->id])->toBe('1')
        ->and($tabBadges['level-'.$levelTwo->id])->toBe('1');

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
