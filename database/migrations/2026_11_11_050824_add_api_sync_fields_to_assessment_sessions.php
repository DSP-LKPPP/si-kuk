<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->string('source', 30)->default('local')->after('code');
            $table->string('external_code', 100)->nullable()->unique()->after('source');
            $table->string('external_status', 30)->nullable()->after('external_code');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->date('birth_date')->nullable()->after('identity_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('birth_date'));
        Schema::table('assessment_sessions', function (Blueprint $table): void {
            $table->dropUnique(['external_code']);
            $table->dropColumn(['source', 'external_code', 'external_status']);
        });
    }
};
