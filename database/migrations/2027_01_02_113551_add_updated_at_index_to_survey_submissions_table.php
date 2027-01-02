<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cache laporan memeriksa jumlah kuesioner dan waktu perubahan terakhirnya setiap kali laporan dibuka.
     */
    public function up(): void
    {
        Schema::table('survey_submissions', function (Blueprint $table): void {
            $table->index('updated_at', 'ssu_updated_idx');
        });
    }

    public function down(): void
    {
        Schema::table('survey_submissions', function (Blueprint $table): void {
            $table->dropIndex('ssu_updated_idx');
        });
    }
};
