<?php

use App\Models\AssessmentSession;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

test('generates a unique slug from the program name when creating and renaming programs', function () {
    Schema::create('assessment_sessions', function (Blueprint $table): void {
        $table->id();
        $table->string('code', 80)->unique();
        $table->string('name');
        $table->string('delivery_mode')->nullable();
        $table->timestamps();
    });

    $firstProgram = AssessmentSession::query()->create([
        'name' => 'Uji Kompetensi PBJ Level 1 Boyolali',
        'code' => 'kode-manual',
    ]);
    $secondProgram = AssessmentSession::query()->create([
        'name' => 'Uji Kompetensi PBJ Level 1 Boyolali',
        'code' => 'kode-manual',
    ]);

    $firstProgram->update(['name' => 'Uji Kompetensi PBJ Level 2 Boyolali']);

    expect($firstProgram->fresh()->code)->toBe('uji-kompetensi-pbj-level-2-boyolali');
    expect($secondProgram->fresh()->code)->toBe('uji-kompetensi-pbj-level-1-boyolali-2');
});

test('clears the location when a program is online and keeps it for onsite programs', function () {
    Schema::create('assessment_sessions', function (Blueprint $table): void {
        $table->id();
        $table->string('code', 80)->unique();
        $table->string('name');
        $table->string('delivery_mode')->nullable();
        $table->string('location')->nullable();
        $table->timestamps();
    });

    $onlineProgram = AssessmentSession::query()->create([
        'name' => 'Program Uji Kompetensi Daring',
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Jakarta',
    ]);
    $onsiteProgram = AssessmentSession::query()->create([
        'name' => 'Program Uji Kompetensi Tatap Muka',
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Aula LKPP, Jakarta',
    ]);

    $onlineProgram->update(['delivery_mode' => 'online']);

    expect($onlineProgram->fresh()->location)->toBeNull();
    expect($onsiteProgram->fresh()->location)->toBe('Aula LKPP, Jakarta');
});
