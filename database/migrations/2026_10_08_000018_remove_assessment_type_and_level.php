<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Legacy masters are retired. Cleanup is handled by migration 000026,
        // which can safely remove either a table or a MySQL VIEW.
        // Keeping this migration a no-op avoids trying to DROP TABLE against
        // a legacy VIEW during migrate:fresh.
    }

    public function down(): void
    {
        // Intentionally no-op. Legacy assessment masters are not restored.
    }
};
