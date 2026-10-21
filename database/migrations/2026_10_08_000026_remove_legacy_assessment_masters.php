<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function dropLegacyObject(string $name): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("DROP VIEW IF EXISTS \"{$name}\"");
            Schema::dropIfExists($name);

            return;
        }

        $database = DB::getDatabaseName();

        $object = DB::table('information_schema.TABLES')
            ->select('TABLE_TYPE')
            ->where('TABLE_SCHEMA', $database)
            ->where('TABLE_NAME', $name)
            ->first();

        if (! $object) {
            return;
        }

        if ($object->TABLE_TYPE === 'VIEW') {
            DB::statement("DROP VIEW `{$name}`");

            return;
        }

        DB::statement("DROP TABLE `{$name}`");
    }

    public function up(): void
    {
        // Retired permanently. The application uses only questionnaire_types
        // and questionnaire_levels.
        $this->dropLegacyObject('assessment_types');
        $this->dropLegacyObject('assessment_levels');
    }

    public function down(): void
    {
        // Legacy assessment masters are intentionally not restored.
    }
};
