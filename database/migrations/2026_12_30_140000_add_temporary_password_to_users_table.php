<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('uses_temporary_password')->default(false)->after('password');
        });

        // Akun buatan sinkronisasi yang belum pernah dipakai pasti belum punya password yang diketahui pemiliknya.
        DB::table('users')
            ->whereIn('id', DB::table('api_user_mappings')->select('user_id'))
            ->whereNull('last_login_at')
            ->whereNull('terms_accepted_at')
            ->whereNull('approved_by')
            ->whereNull('remember_token')
            ->update(['uses_temporary_password' => true]);

        $this->copyExamNumbersToProfiles();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('uses_temporary_password');
        });
    }

    /**
     * Nomor ujian yang sudah ditarik sebelumnya hanya tersimpan di daftar peserta kegiatan.
     */
    private function copyExamNumbersToProfiles(): void
    {
        DB::table('assessment_session_members')
            ->where('role', 'peserta')
            ->whereNotNull('user_id')
            ->whereNotNull('exam_number')
            ->orderBy('id')
            ->each(function (object $member): void {
                if (DB::table('participant_profiles')->where('exam_number', $member->exam_number)->exists()) {
                    return;
                }

                DB::table('participant_profiles')
                    ->where('user_id', $member->user_id)
                    ->whereNull('exam_number')
                    ->update(['exam_number' => $member->exam_number]);
            });
    }
};
