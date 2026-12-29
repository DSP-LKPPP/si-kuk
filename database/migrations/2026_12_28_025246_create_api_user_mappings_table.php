<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_user_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained('api_providers')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('external_id', 100);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['provider_id', 'external_id'], 'api_user_map_provider_external_unique');
            $table->unique(['provider_id', 'user_id'], 'api_user_map_provider_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_user_mappings');
    }
};
