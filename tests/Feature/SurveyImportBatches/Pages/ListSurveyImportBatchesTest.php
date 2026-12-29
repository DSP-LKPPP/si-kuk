<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyImportBatches\Pages\ListSurveyImportBatches;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyImportBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('import history filters update exam scheme tabs and their batch counts', function (): void {
    $this->travelTo('2026-05-10 12:00:00');

    $levelOne = QuestionnaireLevel::query()->updateOrCreate(['code' => 'level_1'], [
        'name' => 'PBJP Level-1',
        'sort_order' => 1,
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
        array $schemeOptions,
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
                ...$schemeOptions,
            ],
        ]);
        $batch->created_at = $createdAt;
        $batch->saveQuietly();

        return $batch->refresh();
    };

    $olderLevelOneBatch = $createBatch('level-one-older.xlsx', 'completed', ['questionnaire_level_id' => $levelOne->id], '2026-05-08 10:00:00');
    $filteredLevelOneBatch = $createBatch('level-one-filtered.xlsx', 'failed', ['exam_scheme' => 'TU01', 'questionnaire_level_id' => $levelOne->id], '2026-05-10 10:00:00');
    $filteredPpkBatch = $createBatch('ppk-filtered.xlsx', 'completed', ['exam_scheme' => 'SK10'], '2026-05-10 11:00:00');

    $page = Livewire::actingAs($admin)
        ->test(ListSurveyImportBatches::class)
        ->assertOk()
        ->assertSeeText('Riwayat Import Kuesioner')
        ->assertSeeText('Pantau arsip impor')
        ->assertCanSeeTableRecords([$olderLevelOneBatch, $filteredLevelOneBatch, $filteredPpkBatch]);

    $tabBadges = fn (): array => collect($page->instance()->getCachedTabs())
        ->map(fn ($tab): ?string => $tab->getBadge())
        ->all();

    expect($tabBadges()['all'])->toBe('3')
        ->and($tabBadges()['skema-TU01'])->toBe('2')
        ->and($tabBadges()['skema-SK10'])->toBe('1');

    $page
        ->filterTable('import_date', ['from' => '2026-05-09'])
        ->assertCanSeeTableRecords([$filteredLevelOneBatch, $filteredPpkBatch])
        ->assertCanNotSeeTableRecords([$olderLevelOneBatch])
        ->filterTable('status', 'completed')
        ->assertCanSeeTableRecords([$filteredPpkBatch])
        ->assertCanNotSeeTableRecords([$olderLevelOneBatch, $filteredLevelOneBatch])
        ->assertSeeText('Riwayat Import Kuesioner · Hasil Filter')
        ->assertSeeText('Tanggal import sejak')
        ->assertSeeText('Status Batch: Berhasil');

    $tabBadges = $tabBadges();

    expect($tabBadges['all'])->toBe('1')
        ->and($tabBadges['skema-TU01'])->toBe('0')
        ->and($tabBadges['skema-SK10'])->toBe('1');
});
