<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\QuestionnaireLevel;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Services\SurveyClusterAssigner;
use App\Services\SurveyFormBuilder;
use App\Support\LevelOneClusterCatalog;
use App\Support\LevelOneForms;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Template master kuesioner Level 1 untuk Peserta, PUK, dan Pengawas sesuai Google Form LKPP,
 * terhubung ke skema kluster Level 1 dan langsung dipublikasikan. Template yang sudah ada tidak diubah.
 */
class LevelOneTemplateSeeder extends Seeder
{
    public function run(): void
    {
        app(SurveyClusterAssigner::class)->installDefaultSchemes();

        foreach (LevelOneForms::definitions() as $audience => $definition) {
            $code = self::formCode($audience);
            if (SurveyForm::withTrashed()->where('code', $code)->exists()) {
                continue;
            }

            DB::transaction(function () use ($audience, $definition, $code): void {
                $form = new SurveyForm;
                $form->forceFill([
                    'code' => $code,
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'audience' => $audience,
                    'survey_cluster_scheme_id' => SurveyClusterScheme::query()->where('code', 'level_1_'.$audience)->value('id'),
                    'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', LevelOneClusterCatalog::LEVEL_CODE)->value('id'),
                    'allow_guest' => true,
                    'is_active' => true,
                ])->save();

                SurveyFormBuilder::saveSections($form, $definition['sections']);
                SurveyFormBuilder::publishVersion($form, 'Template awal kuesioner Level 1 sesuai Google Form.');
            });
        }
    }

    public static function formCode(string $audience): string
    {
        return 'TPL-L1-'.strtoupper($audience);
    }
}
