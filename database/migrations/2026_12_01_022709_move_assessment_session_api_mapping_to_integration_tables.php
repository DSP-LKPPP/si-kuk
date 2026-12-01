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
        $legacyProviderId = DB::table('api_providers')->where('code', 'legacy-import')->value('id');

        if ($legacyProviderId === null) {
            $legacyProviderId = DB::table('api_providers')->insertGetId([
                'code' => 'legacy-import',
                'name' => 'Legacy API imports',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::create('api_assessment_session_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained('api_providers')->restrictOnDelete();
            $table->foreignId('assessment_session_id')->constrained('assessment_sessions')->cascadeOnDelete();
            $table->string('external_id', 100);
            $table->string('external_status', 30)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['provider_id', 'external_id'], 'api_session_map_provider_external_unique');
            $table->unique(['provider_id', 'assessment_session_id'], 'api_session_map_provider_session_unique');
        });

        foreach (
            DB::table('assessment_sessions')
                ->where('source', 'api')
                ->whereNotNull('external_code')
                ->select('id', 'external_code', 'external_status', 'updated_at')
                ->get() as $session
        ) {
            DB::table('api_assessment_session_mappings')->insert([
                'provider_id' => $legacyProviderId,
                'assessment_session_id' => $session->id,
                'external_id' => $session->external_code,
                'external_status' => $session->external_status,
                'last_synced_at' => $session->updated_at,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->dropUnique(['external_code']);
            $table->dropColumn(['source', 'external_code', 'external_status']);
        });
    }

    public function down(): void
    {
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->string('source', 30)->default('local')->after('code');
            $table->string('external_code', 100)->nullable()->unique()->after('source');
            $table->string('external_status', 30)->nullable()->after('external_code');
        });

        // The legacy columns cannot represent multiple provider mappings for one session.
        $restoredSessions = [];
        $restoredExternalIds = [];

        foreach (
            DB::table('api_assessment_session_mappings')
                ->orderBy('id')
                ->select('assessment_session_id', 'external_id', 'external_status')
                ->get() as $mapping
        ) {
            if (isset($restoredSessions[$mapping->assessment_session_id]) || isset($restoredExternalIds[$mapping->external_id])) {
                continue;
            }

            DB::table('assessment_sessions')
                ->where('id', $mapping->assessment_session_id)
                ->update([
                    'source' => 'api',
                    'external_code' => $mapping->external_id,
                    'external_status' => $mapping->external_status,
                ]);

            $restoredSessions[$mapping->assessment_session_id] = true;
            $restoredExternalIds[$mapping->external_id] = true;
        }

        Schema::dropIfExists('api_assessment_session_mappings');
    }
};
