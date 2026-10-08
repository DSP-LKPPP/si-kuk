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
        Schema::table('survey_forms', function (Blueprint $table): void {
            $table->boolean('allow_guest')->default(false)->change();
        });
        DB::table('survey_forms')->update(['allow_guest' => false]);

        Schema::table('survey_access_links', function (Blueprint $table): void {
            $table->boolean('requires_login')->default(true)->after('is_active');
        });
    }

    public function down(): void
    {
        DB::table('survey_forms')->update(['allow_guest' => false]);

        Schema::table('survey_access_links', function (Blueprint $table): void {
            $table->dropColumn('requires_login');
        });
        Schema::table('survey_forms', function (Blueprint $table): void {
            $table->boolean('allow_guest')->default(true)->change();
        });
    }
};
