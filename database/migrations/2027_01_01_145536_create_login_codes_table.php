<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('email');
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('replaced_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['email', 'id']);
            $table->index('locked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_codes');
    }
};
