<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_request_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained('api_providers')->restrictOnDelete();
            $table->string('http_method', 10);
            $table->string('endpoint', 255);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('duration_ms');
            $table->string('outcome', 12);
            $table->string('error_type', 100)->nullable();
            $table->timestamp('requested_at');
            $table->index(['requested_at', 'provider_id'], 'api_request_logs_requested_provider_idx');
            $table->index(['requested_at', 'outcome'], 'api_request_logs_requested_outcome_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_request_logs');
    }
};
