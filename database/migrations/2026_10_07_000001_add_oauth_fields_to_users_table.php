<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 30)->nullable()->after('email');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index('phone');
            $table->index('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['phone']);
            $table->dropIndex(['last_login_at']);
            $table->dropColumn(['phone', 'last_login_at']);
        });
    }
};
