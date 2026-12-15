<?php

use App\Services\SurveyClusterAssigner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Mengisi skema kluster bawaan Level 1 (PUK, Pengawas, Peserta), lalu menghubungkan pertanyaan
     * template yang sudah ada ke klusternya berdasarkan katalog butir rekap Excel.
     */
    public function up(): void
    {
        $assigner = app(SurveyClusterAssigner::class);
        $assigner->installDefaultSchemes();
        $assigner->assignAll();
    }

    public function down(): void
    {
        // Data skema dihapus bersama tabelnya pada migrasi pembuatan skema kluster.
    }
};
