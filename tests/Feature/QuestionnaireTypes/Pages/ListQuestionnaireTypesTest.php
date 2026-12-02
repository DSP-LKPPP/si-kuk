<?php

declare(strict_types=1);

use App\Filament\Resources\QuestionnaireTypes\Pages\ListQuestionnaireTypes;
use App\Models\QuestionnaireType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('questionnaire type filters show compact matching records and their context', function (): void {
    $this->travelTo('2026-06-10 12:00:00');

    $admin = User::query()->create([
        'name' => 'Admin Jenis',
        'email' => 'questionnaire-type-list-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:QuestionnaireType',
        'guard_name' => 'web',
    ]));

    $createType = function (string $code, string $name, bool $isActive, string $createdAt): QuestionnaireType {
        $type = QuestionnaireType::query()->create([
            'code' => $code,
            'name' => $name,
            'description' => 'Deskripsi '.$name,
            'is_active' => $isActive,
        ]);
        $type->created_at = $createdAt;
        $type->saveQuietly();

        return $type->refresh();
    };

    $matchingType = $createType('type-match', 'Jenis Sesuai', true, '2026-06-07 10:00:00');
    $inactiveType = $createType('type-inactive', 'Jenis Nonaktif', false, '2026-06-08 10:00:00');
    $beforeDateRange = $createType('type-before', 'Jenis Sebelum', true, '2026-06-04 10:00:00');
    $afterDateRange = $createType('type-after', 'Jenis Setelah', true, '2026-06-11 10:00:00');

    $page = Livewire::actingAs($admin)
        ->test(ListQuestionnaireTypes::class)
        ->assertOk()
        ->assertSee('Panduan')
        ->assertSee('Kode')
        ->filterTable('is_active', '1')
        ->filterTable('created_at', [
            'from' => '2026-06-05',
            'until' => '2026-06-10',
        ])
        ->assertCanSeeTableRecords([$matchingType])
        ->assertCanNotSeeTableRecords([$inactiveType, $beforeDateRange, $afterDateRange])
        ->assertSeeText('Jenis Kuesioner · Hasil Filter')
        ->assertSeeText('Status: Aktif')
        ->assertSeeText('Tanggal dibuat: 05 Jun 2026 – 10 Jun 2026');

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(3);
});
