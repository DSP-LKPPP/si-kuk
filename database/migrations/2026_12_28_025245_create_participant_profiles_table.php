<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tipe dan panjang kolom mengikuti tabel participants/users di sistem sumber (Metabase).
     */
    public function up(): void
    {
        Schema::create('participant_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nip', 191)->nullable()->index();
            $table->string('nik', 20)->nullable()->index();
            $table->string('nrp', 20)->nullable();
            $table->tinyInteger('gender')->nullable();
            $table->text('last_education')->nullable();
            $table->string('exam_number', 191)->nullable()->unique();
            $table->text('employment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_profiles');
    }
};
