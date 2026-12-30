<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Level dan jenis TUK template disimpan sebagai data. Sebelumnya online/onsite ditebak dari nama template,
 * jadi tebakan yang sama dipakai sekali di sini agar template lama tetap berlaku untuk ujian yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('survey_forms', function (Blueprint $table): void {
            $table->foreignId('questionnaire_level_id')->nullable()->after('survey_cluster_scheme_id')->constrained()->nullOnDelete();
            $table->json('tuk_types')->nullable()->after('questionnaire_level_id');
        });

        $levelOneId = DB::table('questionnaire_levels')->where('code', 'level_1')->value('id');
        $schemeLevels = DB::table('survey_cluster_schemes')->pluck('questionnaire_level_id', 'id');

        DB::table('survey_forms')->whereNull('assessment_session_id')->orderBy('id')->get()
            ->each(function (object $form) use ($levelOneId, $schemeLevels): void {
                $name = Str::lower($form->code.' '.$form->name);
                $isOnline = Str::contains($name, ['online', 'daring']);
                $isOnsite = Str::contains($name, ['daerah', 'onsite']);
                $tukTypes = match (true) {
                    $form->audience !== 'peserta' || $isOnline === $isOnsite => null,
                    $isOnline => ['tuk_sewaktu_tersebar'],
                    default => ['tuk_mandiri', 'tuk_sewaktu_terpusat'],
                };

                DB::table('survey_forms')->where('id', $form->id)->update([
                    'questionnaire_level_id' => $schemeLevels[$form->survey_cluster_scheme_id] ?? $levelOneId,
                    'tuk_types' => $tukTypes === null ? null : json_encode($tukTypes),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('survey_forms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('questionnaire_level_id');
            $table->dropColumn('tuk_types');
        });
    }
};
