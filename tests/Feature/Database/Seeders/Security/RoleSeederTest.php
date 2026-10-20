<?php

use Database\Seeders\Security\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

test('creates the asesor role for the web guard', function () {
    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('guard_name');
        $table->timestamps();
        $table->unique(['name', 'guard_name']);
    });

    $this->seed(RoleSeeder::class);

    $this->assertDatabaseHas('roles', [
        'name' => 'asesor',
        'guard_name' => 'web',
    ]);
});
