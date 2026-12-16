<?php

use App\Models\QuestionnaireLevel;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Level yang tidak dipakai Google Form mana pun. Rinciannya (PPK, Pokja, Kepala UKPBJ, JFPPBJ)
     * kini menjadi Skema Uji Kompetensi di dalam level Non Level 1.
     *
     * @var list<string>
     */
    private const UNUSED_LEVEL_CODES = ['pbjp_level_3', 'pbjp_level_4', 'jffpbj'];

    /**
     * Menonaktifkan level yang tidak dipakai. Datanya tetap ada dan dapat diaktifkan kembali
     * dari menu Kuesioner → Level Kuesioner.
     */
    public function up(): void
    {
        QuestionnaireLevel::query()->whereIn('code', self::UNUSED_LEVEL_CODES)->update(['is_active' => false]);
    }

    public function down(): void
    {
        QuestionnaireLevel::query()->whereIn('code', self::UNUSED_LEVEL_CODES)->update(['is_active' => true]);
    }
};
