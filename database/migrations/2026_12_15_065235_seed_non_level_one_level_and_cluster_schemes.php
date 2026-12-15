<?php

use App\Models\QuestionnaireLevel;
use App\Models\SurveyClusterScheme;
use App\Services\SurveyClusterAssigner;
use App\Support\NonLevelOneClusterCatalog;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Menambahkan level Non Level 1 ke master level lalu memasang skema kluster bawaan Non Level 1
     * (Peserta, Asesor, Pengawas, PUK, Tim Layanan). Level dan skema yang sudah ada tidak diubah.
     */
    public function up(): void
    {
        QuestionnaireLevel::query()->firstOrCreate(
            ['code' => NonLevelOneClusterCatalog::LEVEL_CODE],
            ['name' => NonLevelOneClusterCatalog::LEVEL_NAME, 'sort_order' => 5, 'is_active' => true],
        );

        app(SurveyClusterAssigner::class)->installDefaultSchemes();
    }

    public function down(): void
    {
        SurveyClusterScheme::query()->where('code', 'like', 'non_level_1_%')->each(function (SurveyClusterScheme $scheme): void {
            $scheme->clusters()->delete();
            $scheme->delete();
        });
    }
};
