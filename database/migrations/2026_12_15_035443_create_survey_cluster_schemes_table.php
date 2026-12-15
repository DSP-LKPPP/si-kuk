<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Skema kluster (per jenis responden & level) beserta klusternya. Pertanyaan template
     * dihubungkan ke kluster, dan template memilih skema yang dipakai.
     */
    public function up(): void
    {
        Schema::create('survey_cluster_schemes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->string('audience', 30);
            $table->foreignId('questionnaire_level_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('scale_max')->default(5);
            $table->string('numbering', 20)->default('item');
            $table->text('description')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['audience', 'questionnaire_level_id', 'is_active'], 'scs_audience_level_idx');
        });

        Schema::create('survey_clusters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('survey_cluster_scheme_id')->constrained()->cascadeOnDelete();
            $table->string('code', 80);
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['survey_cluster_scheme_id', 'code'], 'sc_scheme_code_uq');
        });

        Schema::table('survey_forms', function (Blueprint $table): void {
            $table->foreignId('survey_cluster_scheme_id')->nullable()->after('assessment_session_id')->constrained()->nullOnDelete();
        });

        Schema::table('survey_questions', function (Blueprint $table): void {
            $table->foreignId('survey_cluster_id')->nullable()->after('survey_section_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('survey_questions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('survey_cluster_id');
        });

        Schema::table('survey_forms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('survey_cluster_scheme_id');
        });

        Schema::dropIfExists('survey_clusters');
        Schema::dropIfExists('survey_cluster_schemes');
    }
};
