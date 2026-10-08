<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Retired legacy migration.
        // The application uses questionnaire_types instead.
        // Intentionally left as a no-op so migrate:fresh never recreates
        // the old assessment_types table or collides with a legacy VIEW.
    }

    public function down(): void
    {
        // Intentionally no-op. Legacy assessment types are retired.
    }
};
