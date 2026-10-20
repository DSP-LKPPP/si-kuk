<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'color_theme')) {
                $table->string('color_theme', 32)->default('encstudio')->after('email');
            }
            if (! Schema::hasColumn('users', 'skin')) {
                $table->string('skin', 16)->nullable();
            }
            if (! Schema::hasColumn('users', 'nav_layout')) {
                $table->string('nav_layout', 32)->nullable();
            }
            if (! Schema::hasColumn('users', 'content_width')) {
                $table->string('content_width', 16)->nullable();
            }
            if (! Schema::hasColumn('users', 'table_density')) {
                $table->string('table_density', 16)->nullable();
            }
            if (! Schema::hasColumn('users', 'navbar_behavior')) {
                $table->string('navbar_behavior', 16)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['color_theme', 'skin', 'nav_layout', 'content_width', 'table_density', 'navbar_behavior'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
