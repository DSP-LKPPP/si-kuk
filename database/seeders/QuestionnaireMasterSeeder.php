<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Support\NonLevelOneClusterCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionnaireMasterSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            QuestionnaireType::updateOrCreate(
                ['code' => 'uji_kompetensi'],
                [
                    'name' => 'Kuesioner Uji Kompetensi',
                    'description' => 'Kuesioner untuk menghimpun umpan balik penyelenggaraan kegiatan Pengadaan Barang/Jasa Pemerintah (PBJP). Materi dan istilah kompetensi mengacu pada publikasi resmi LKPP.',
                    'is_active' => true,
                ],
            );

            // Reuse the existing Level 1 code seeded by the original migration,
            // so running this seeder will update it rather than create a duplicate.
            // Level aktif = kelompok Google Form (Level 1 dan Non Level 1). Level 3, Level 4, dan JFFPBJ tidak
            // dipakai; rinciannya kini Skema Uji Kompetensi di Non Level 1, sehingga dibiarkan nonaktif.
            $levels = [
                ['code' => 'level_1', 'name' => 'Pengadaan Barang/Jasa Pemerintah (PBJP) Level-1', 'sort_order' => 1, 'is_active' => true],
                ['code' => 'pbjp_level_3', 'name' => 'Pengadaan Barang/Jasa Pemerintah (PBJP) Level 3', 'sort_order' => 2, 'is_active' => false],
                ['code' => 'pbjp_level_4', 'name' => 'Pengadaan Barang/Jasa Pemerintah (PBJP) Level 4', 'sort_order' => 3, 'is_active' => false],
                ['code' => 'jffpbj', 'name' => 'JFFPBJ', 'sort_order' => 4, 'is_active' => false],
                ['code' => NonLevelOneClusterCatalog::LEVEL_CODE, 'name' => NonLevelOneClusterCatalog::LEVEL_NAME, 'sort_order' => 5, 'is_active' => true],
            ];

            foreach ($levels as $level) {
                QuestionnaireLevel::updateOrCreate(['code' => $level['code']], [
                    'name' => $level['name'],
                    'sort_order' => $level['sort_order'],
                    'is_active' => $level['is_active'],
                ]);
            }
        });
    }
}
