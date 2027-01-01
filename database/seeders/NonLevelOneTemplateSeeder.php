<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\QuestionnaireLevel;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Services\NonLevelOneTemplateWriter;
use App\Services\SurveyClusterAssigner;
use App\Services\SurveyFormBuilder;
use App\Services\SurveyFormImportService;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\NonLevelOneForms;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Template master kuesioner Non Level 1 untuk Peserta, Asesor, Pengawas, PUK, dan Tim Layanan.
 * Dibuat lewat jalur Import Template Kuesioner (file template + sheet Struktur Form) lalu dipublikasikan.
 * Template yang sudah ada tidak diubah.
 */
class NonLevelOneTemplateSeeder extends Seeder
{
    public function run(): void
    {
        QuestionnaireLevel::query()->firstOrCreate(
            ['code' => NonLevelOneClusterCatalog::LEVEL_CODE],
            ['name' => NonLevelOneClusterCatalog::LEVEL_NAME, 'sort_order' => 5, 'is_active' => true],
        );
        app(SurveyClusterAssigner::class)->installDefaultSchemes();

        foreach (NonLevelOneForms::definitions() as $audience => $definition) {
            $code = self::formCode($audience);
            if (SurveyForm::withTrashed()->where('code', $code)->exists()) {
                continue;
            }

            $relativePath = 'seed-templates/'.$audience.'.xlsx';
            Storage::disk('local')->makeDirectory('seed-templates');
            (new NonLevelOneTemplateWriter)->write($audience, Storage::disk('local')->path($relativePath));

            $questions = array_values(array_filter(
                SurveyFormImportService::inspect($relativePath)['questions'],
                static fn (array $question): bool => (bool) ($question['include'] ?? true),
            ));
            Storage::disk('local')->delete($relativePath);

            $form = SurveyFormImportService::createFormFromImport([
                'name' => $definition['name'],
                'description' => $definition['description'],
                'audience' => $audience,
                'questions' => $questions,
                'filename' => NonLevelOneTemplateWriter::fileName($audience),
                'survey_cluster_scheme_id' => SurveyClusterScheme::query()->where('code', 'non_level_1_'.$audience)->value('id'),
                'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', NonLevelOneClusterCatalog::LEVEL_CODE)->value('id'),
            ]);
            $form->forceFill(['code' => $code])->saveQuietly();

            SurveyFormBuilder::publishVersion($form, 'Template awal kuesioner Non Level 1 sesuai Google Form.');
        }
    }

    public static function formCode(string $audience): string
    {
        return 'TPL-NL1-'.strtoupper($audience);
    }
}
