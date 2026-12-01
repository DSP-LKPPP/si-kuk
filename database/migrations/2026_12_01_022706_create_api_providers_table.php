<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Normalize provider identifiers in API sync logs. */
    public function up(): void
    {
        Schema::create('api_providers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->timestamps();
        });

        foreach (DB::table('api_sync_logs')->select('provider')->distinct()->pluck('provider') as $providerCode) {
            DB::table('api_providers')->insert([
                'code' => $providerCode,
                'name' => Str::headline(str_replace(['-', '_'], ' ', $providerCode)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('api_sync_logs', function (Blueprint $table): void {
            $table->foreignId('provider_id')
                ->nullable()
                ->after('id')
                ->constrained('api_providers')
                ->nullOnDelete();
        });

        foreach (DB::table('api_sync_logs')->select('id', 'provider')->get() as $syncLog) {
            $providerId = DB::table('api_providers')->where('code', $syncLog->provider)->value('id');

            DB::table('api_sync_logs')
                ->where('id', $syncLog->id)
                ->update(['provider_id' => $providerId]);
        }

        Schema::table('api_sync_logs', function (Blueprint $table): void {
            $table->dropIndex(['provider', 'created_at']);
            $table->dropColumn('provider');
            $table->index(['provider_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('api_sync_logs', function (Blueprint $table): void {
            $table->string('provider', 30)->nullable()->after('id');
        });

        foreach (
            DB::table('api_sync_logs')
                ->leftJoin('api_providers', 'api_sync_logs.provider_id', '=', 'api_providers.id')
                ->select('api_sync_logs.id', 'api_providers.code')
                ->get() as $syncLog
        ) {
            DB::table('api_sync_logs')
                ->where('id', $syncLog->id)
                ->update(['provider' => $syncLog->code ?? 'unknown']);
        }

        Schema::table('api_sync_logs', function (Blueprint $table): void {
            $table->dropIndex(['provider_id', 'created_at']);
            $table->dropForeign(['provider_id']);
            $table->dropColumn('provider_id');
            $table->index(['provider', 'created_at']);
        });

        Schema::dropIfExists('api_providers');
    }
};
