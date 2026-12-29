<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Security
        |--------------------------------------------------------------------------
        */
        $this->call([
            Security\RoleSeeder::class,
            QuestionnaireMasterSeeder::class,
            LevelOneTemplateSeeder::class,
            NonLevelOneTemplateSeeder::class,
            Security\UserSeeder::class,
        ]);
    }
}
