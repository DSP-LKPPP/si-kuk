<?php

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
        Schema::table('assessment_session_members', function (Blueprint $table) {
            $table->string('identity_number', 60)->nullable()->after('user_id')->index();
            $table->string('email')->nullable()->after('identity_number');
            $table->string('full_name')->nullable()->after('email');
            $table->string('attendance_status', 30)->nullable()->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_session_members', function (Blueprint $table) {
            $table->dropIndex(['identity_number']);
            $table->dropColumn(['identity_number', 'email', 'full_name', 'attendance_status']);
        });
    }
};
