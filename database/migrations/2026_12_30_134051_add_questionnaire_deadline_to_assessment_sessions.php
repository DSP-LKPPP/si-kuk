<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dulu kuesioner diperpanjang dengan memundurkan waktu selesai ujian. Perpanjangan itu dipindahkan ke
     * kolomnya sendiri, dan waktu selesai ujian dikembalikan ke jadwal sesi terakhirnya.
     */
    public function up(): void
    {
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->dateTime('questionnaire_deadline_at')->nullable()->after('ends_at');
        });

        $lastSlotEnds = DB::table('assessment_session_slots')
            ->where('is_cancelled', false)
            ->whereNotNull('ends_at')
            ->groupBy('assessment_session_id')
            ->selectRaw('assessment_session_id, max(ends_at) as ends_at')
            ->pluck('ends_at', 'assessment_session_id');

        foreach ($lastSlotEnds as $sessionId => $slotEnd) {
            $sessionEnd = DB::table('assessment_sessions')->where('id', $sessionId)->value('ends_at');

            if ($sessionEnd !== null && ! Carbon::parse($sessionEnd)->equalTo(Carbon::parse($slotEnd))) {
                DB::table('assessment_sessions')->where('id', $sessionId)->update([
                    'ends_at' => $slotEnd,
                    'questionnaire_deadline_at' => Carbon::parse($sessionEnd)->addDays(7),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->dropColumn('questionnaire_deadline_at');
        });
    }
};
