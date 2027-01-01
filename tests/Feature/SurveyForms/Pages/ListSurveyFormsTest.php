<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyForms\Pages\ListSurveyForms;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyForm;
use App\Models\User;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('template kuesioner filters keep the list concise and show the active context', function (): void {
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
        ->filterTable('audience', 'peserta')
        ->filterTable('is_active', '1')
        ->filterTable('created_at', [
            'from' => '2026-06-05',
            'until' => '2026-06-10',
        ])
        ->assertCanSeeTableRecords([$matchingForm])
        ->assertCanNotSeeTableRecords([$beforeDateRange, $inactiveForm, $differentAudience, $afterDateRange])
        ->assertSeeText('Template Kuesioner · Hasil Filter')
        ->assertSeeText('Pengisi: Peserta')
        ->assertSeeText('Akses: Aktif')
        ->assertSeeText('Tanggal dibuat: 05 Jun 2026 – 10 Jun 2026');

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(4);
});

test('templates are grouped by level and tabs separate live, drafted, and inactive ones', function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    $this->actingAs(UserFactory::new()->create(['account_status' => 'approved'])->givePermissionTo(Permission::findOrCreate('ViewAny:SurveyForm', 'web')));
    $levelIds = QuestionnaireLevel::query()->pluck('id', 'code');

    $createForm = function (string $name, string $levelCode, array $versionStatuses, bool $isActive = true) use ($levelIds): SurveyForm {
        $form = SurveyForm::query()->create([
            'code' => str($name)->slug()->toString(), 'name' => $name, 'audience' => 'peserta',
            'questionnaire_level_id' => $levelIds[$levelCode], 'is_active' => $isActive,
        ]);
        foreach ($versionStatuses as $index => $status) {
            $form->versions()->create(['version' => $index + 1, 'status' => $status]);
        }

        return $form;
    };
    $nonLevelOne = $createForm('Template Non Level', 'non_level_1', ['published']);
    $levelOne = $createForm('Template Level Satu', 'level_1', ['published', 'draft']);
    $unpublished = $createForm('Template Baru', 'level_1', ['draft']);
    $inactive = $createForm('Template Lama', 'level_1', ['published'], false);

    Livewire::test(ListSurveyForms::class)
        ->assertSeeInOrder(['Template Level Satu', 'Template Non Level'])
        ->assertSee(['Draf versi 2 belum dipublikasikan', 'Belum tayang', 'Coba isi'])
        ->set('activeTab', 'live')->assertCanSeeTableRecords([$levelOne, $nonLevelOne])->assertCanNotSeeTableRecords([$unpublished, $inactive])
        ->set('activeTab', 'draft')->assertCanSeeTableRecords([$levelOne, $unpublished])->assertCanNotSeeTableRecords([$nonLevelOne, $inactive])
        ->set('activeTab', 'inactive')->assertCanSeeTableRecords([$inactive])->assertCanNotSeeTableRecords([$levelOne, $nonLevelOne, $unpublished]);
});
