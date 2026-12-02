<?php

declare(strict_types=1);

use App\Filament\Resources\QuestionnaireLevels\Pages\ListQuestionnaireLevels;
use App\Models\QuestionnaireLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('questionnaire level filters show compact matching records and their context', function (): void {
    $this->travelTo('2026-06-10 12:00:00');

    $admin = User::query()->create([
        'name' => 'Admin Level',
        'email' => 'questionnaire-level-list-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:QuestionnaireLevel',
        'guard_name' => 'web',
    ]));

    $createLevel = function (string $code, string $name, int $sortOrder, bool $isActive, string $createdAt): QuestionnaireLevel {
        $level = QuestionnaireLevel::query()->create([
            'code' => $code,
            'name' => $name,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ]);
        $level->created_at = $createdAt;
        $level->saveQuietly();

        return $level->refresh();
    };

    $matchingLevel = $createLevel('level-match', 'Level Sesuai', 1, true, '2026-06-07 10:00:00');
    $inactiveLevel = $createLevel('level-inactive', 'Level Nonaktif', 2, false, '2026-06-08 10:00:00');
    $beforeDateRange = $createLevel('level-before', 'Level Sebelum', 3, true, '2026-06-04 10:00:00');
    $afterDateRange = $createLevel('level-after', 'Level Setelah', 4, true, '2026-06-11 10:00:00');

    $page = Livewire::actingAs($admin)
        ->test(ListQuestionnaireLevels::class)
        ->assertOk()
        ->assertSee('Panduan')
        ->assertSee('Urutan')
        ->filterTable('is_active', '1')
        ->filterTable('created_at', [
            'from' => '2026-06-05',
            'until' => '2026-06-10',
        ])
        ->assertCanSeeTableRecords([$matchingLevel])
        ->assertCanNotSeeTableRecords([$inactiveLevel, $beforeDateRange, $afterDateRange])
        ->assertSeeText('Level Kuesioner · Hasil Filter')
        ->assertSeeText('Status: Aktif')
        ->assertSeeText('Tanggal dibuat: 05 Jun 2026 – 10 Jun 2026');

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(3);
});
