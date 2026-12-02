<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyImportBatches\Pages\ListSurveyImportBatches;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyImportBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('import history filters update level tabs and their batch counts', function (): void {
    $this->travelTo('2026-05-10 12:00:00');

    $typeOne = QuestionnaireType::query()->create([
        'code' => 'import-type-one',
        'name' => 'Jenis Ujian Satu',
        'is_active' => true,
    ]);
    $typeTwo = QuestionnaireType::query()->create([
        'code' => 'import-type-two',
        'name' => 'Jenis Ujian Dua',
        'is_active' => true,
    ]);
    $levelOne = QuestionnaireLevel::query()->create([
        'code' => 'import-level-one',
        'name' => 'PBJP Level-1',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $levelTwo = QuestionnaireLevel::query()->create([
        'code' => 'import-level-two',
        'name' => 'PBJP Level 2',
        'sort_order' => 2,
        'is_active' => true,
    ]);

    $admin = User::query()->create([
        'name' => 'Admin Riwayat Import',
        'email' => 'import-history-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:SurveyImportBatch',
        'guard_name' => 'web',
    ]));

    $createBatch = function (
        string $filename,
        string $status,
        QuestionnaireLevel $level,
        QuestionnaireType $type,
        string $createdAt,
    ): SurveyImportBatch {
        $batch = SurveyImportBatch::query()->create([
            'original_filename' => $filename,
            'path' => 'survey-result-imports/'.$filename,
            'status' => $status,
            'total_rows' => 10,
            'options' => [
                'form_name' => 'Form '.$filename,
                'audience' => 'peserta',
                'questionnaire_type_id' => $type->id,
                'questionnaire_level_id' => $level->id,
            ],
        ]);
        $batch->created_at = $createdAt;
        $batch->saveQuietly();

        return $batch->refresh();
    };

    $olderLevelOneBatch = $createBatch('level-one-older.xlsx', 'completed', $levelOne, $typeOne, '2026-05-08 10:00:00');
    $filteredLevelOneBatch = $createBatch('level-one-filtered.xlsx', 'failed', $levelOne, $typeTwo, '2026-05-10 10:00:00');
    $filteredLevelTwoBatch = $createBatch('level-two-filtered.xlsx', 'completed', $levelTwo, $typeOne, '2026-05-10 11:00:00');

    $page = Livewire::actingAs($admin)
        ->test(ListSurveyImportBatches::class)
        ->assertOk()
        ->assertSeeText('Riwayat Import Kuesioner')
        ->assertSeeText('Pantau arsip impor')
        ->assertCanSeeTableRecords([$olderLevelOneBatch, $filteredLevelOneBatch, $filteredLevelTwoBatch]);

    $tabBadges = fn (): array => collect($page->instance()->getCachedTabs())
        ->map(fn ($tab): ?string => $tab->getBadge())
        ->all();

    expect($tabBadges()['all'])->toBe('3')
        ->and($tabBadges()['level-'.$levelOne->id])->toBe('2')
        ->and($tabBadges()['level-'.$levelTwo->id])->toBe('1');

    $page
        ->filterTable('import_date', ['from' => '2026-05-09'])
        ->assertCanSeeTableRecords([$filteredLevelOneBatch, $filteredLevelTwoBatch])
        ->assertCanNotSeeTableRecords([$olderLevelOneBatch])
        ->filterTable('questionnaire_type_id', (string) $typeOne->id)
        ->assertCanSeeTableRecords([$filteredLevelTwoBatch])
        ->assertCanNotSeeTableRecords([$olderLevelOneBatch, $filteredLevelOneBatch])
        ->assertSeeText('Riwayat Import Kuesioner · Hasil Filter')
        ->assertSeeText('Tanggal import sejak')
        ->assertSeeText('Jenis Ujian: Jenis Ujian Satu');

    $tabBadges = $tabBadges();

    expect($tabBadges['all'])->toBe('1')
        ->and($tabBadges['level-'.$levelOne->id])->toBe('0')
        ->and($tabBadges['level-'.$levelTwo->id])->toBe('1');
});
