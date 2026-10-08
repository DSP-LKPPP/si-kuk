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
        // The canonical masters are questionnaire_types/questionnaire_levels.
        // This migration repairs installations that may have missed 000019.
        if (! Schema::hasTable('questionnaire_types')) {
            Schema::create('questionnaire_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 80)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('questionnaire_levels')) {
            Schema::create('questionnaire_levels', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 80)->unique();
                $table->string('name');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! DB::table('questionnaire_types')->where('code', 'uji_kompetensi')->exists()) {
            DB::table('questionnaire_types')->insert([
                'code' => 'uji_kompetensi',
                'name' => 'Kuesioner Uji Kompetensi',
                'description' => 'Kuesioner evaluasi kegiatan Uji Kompetensi.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! DB::table('questionnaire_levels')->where('code', 'level_1')->exists()) {
            DB::table('questionnaire_levels')->insert([
                'code' => 'level_1',
                'name' => 'Level 1',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('assessment_sessions')) {
            Schema::table('assessment_sessions', function (Blueprint $table): void {
                if (! Schema::hasColumn('assessment_sessions', 'questionnaire_type_id')) {
                    $table->foreignId('questionnaire_type_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('questionnaire_types')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('assessment_sessions', 'questionnaire_level_id')) {
                    $table->foreignId('questionnaire_level_id')
                        ->nullable()
                        ->after('questionnaire_type_id')
                        ->constrained('questionnaire_levels')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        // Canonical questionnaire tables are owned by migration 000019.
    }
};
