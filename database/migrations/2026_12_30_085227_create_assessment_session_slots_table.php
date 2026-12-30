<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris assessment_sessions menjadi satu kegiatan, dan sesi ujiannya disimpan di tabel sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_session_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_session_id')->constrained('assessment_sessions')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('registered_participants')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('is_cancelled')->default(false);
            $table->timestamps();
            $table->index(['assessment_session_id', 'starts_at'], 'ass_slot_session_start_idx');
        });

        Schema::table('assessment_session_members', function (Blueprint $table): void {
            $table->foreignId('assessment_session_slot_id')->nullable()->after('assessment_session_id')
                ->constrained('assessment_session_slots', indexName: 'asm_slot_foreign')->nullOnDelete();
        });

        Schema::table('api_assessment_session_mappings', function (Blueprint $table): void {
            // Satu kegiatan memiliki beberapa ID jadwal, masing-masing untuk satu sesi.
            $table->dropUnique('api_session_map_provider_session_unique');
            $table->foreignId('assessment_session_slot_id')->nullable()->after('assessment_session_id')
                ->constrained('assessment_session_slots', indexName: 'api_session_map_slot_foreign')->nullOnDelete();
            $table->string('external_group_id', 100)->nullable()->after('external_id');
            $table->index(['provider_id', 'external_group_id'], 'api_session_map_provider_group_idx');
        });
    }

    public function down(): void
    {
        $hasMergedSessions = DB::table('api_assessment_session_mappings')
            ->select('provider_id', 'assessment_session_id')
            ->groupBy('provider_id', 'assessment_session_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasMergedSessions) {
            throw new RuntimeException('Sessions with several slots exist; the previous schema cannot represent them.');
        }

        Schema::table('api_assessment_session_mappings', function (Blueprint $table): void {
            $table->dropForeign('api_session_map_slot_foreign');
            $table->dropIndex('api_session_map_provider_group_idx');
            $table->dropColumn(['assessment_session_slot_id', 'external_group_id']);
            $table->unique(['provider_id', 'assessment_session_id'], 'api_session_map_provider_session_unique');
        });

        Schema::table('assessment_session_members', function (Blueprint $table): void {
            $table->dropForeign('asm_slot_foreign');
            $table->dropColumn('assessment_session_slot_id');
        });

        Schema::dropIfExists('assessment_session_slots');
    }
};
