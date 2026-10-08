<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_session_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 30);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['assessment_session_id', 'user_id', 'role'], 'asm_session_user_role_unique');
            $table->index(['assessment_session_id', 'role'], 'asm_session_role_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_session_members');
    }
};
