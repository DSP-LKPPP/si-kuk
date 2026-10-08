<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Retired legacy migration.
        // The application uses questionnaire_levels instead.
        // Intentionally left as a no-op so migrate:fresh never recreates
        // the old assessment_levels table or collides with a legacy VIEW.
    }

    public function down(): void
    {
        // Intentionally no-op. Legacy assessment levels are retired.
    }
};
