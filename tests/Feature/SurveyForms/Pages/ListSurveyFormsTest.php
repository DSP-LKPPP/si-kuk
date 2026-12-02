<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyForms\Pages\ListSurveyForms;
use App\Models\SurveyForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('template form filters keep the list concise and show the active context', function (): void {
    $this->travelTo('2026-06-10 12:00:00');

    $admin = User::query()->create([
        'name' => 'Admin Template',
        'email' => 'template-list-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:SurveyForm',
        'guard_name' => 'web',
    ]));

    $createForm = function (string $code, string $name, string $audience, bool $isActive, string $createdAt): SurveyForm {
        $form = SurveyForm::query()->create([
            'code' => $code,
            'name' => $name,
            'description' => 'Deskripsi '.$name,
            'audience' => $audience,
            'is_active' => $isActive,
        ]);
        $form->created_at = $createdAt;
        $form->saveQuietly();

        return $form->refresh();
    };

    $matchingForm = $createForm('template-match', 'Template Cocok', 'peserta', true, '2026-06-07 10:00:00');
    $beforeDateRange = $createForm('template-before', 'Template Sebelum', 'peserta', true, '2026-06-04 10:00:00');
    $inactiveForm = $createForm('template-inactive', 'Template Nonaktif', 'peserta', false, '2026-06-08 10:00:00');
    $differentAudience = $createForm('template-audience', 'Template Pengawas', 'pengawas', true, '2026-06-08 10:00:00');
    $afterDateRange = $createForm('template-after', 'Template Setelah', 'peserta', true, '2026-06-11 10:00:00');

    $page = Livewire::actingAs($admin)
        ->test(ListSurveyForms::class)
        ->assertOk()
        ->assertSee('Panduan')
        ->assertSee('Nama form')
        ->filterTable('audience', 'peserta')
        ->filterTable('is_active', '1')
        ->filterTable('created_at', [
            'from' => '2026-06-05',
            'until' => '2026-06-10',
        ])
        ->assertCanSeeTableRecords([$matchingForm])
        ->assertCanNotSeeTableRecords([$beforeDateRange, $inactiveForm, $differentAudience, $afterDateRange])
        ->assertSeeText('Template Form · Hasil Filter')
        ->assertSeeText('Pengisi: Peserta')
        ->assertSeeText('Akses: Aktif')
        ->assertSeeText('Tanggal dibuat: 05 Jun 2026 – 10 Jun 2026');

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(4);
});
