<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questionnaire_level_user', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('questionnaire_level_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'questionnaire_level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questionnaire_level_user');
    }
};
