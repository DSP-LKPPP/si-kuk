<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurveyCluster>
 */
class SurveyClusterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'survey_cluster_scheme_id' => SurveyClusterScheme::factory(),
            'code' => fake()->unique()->lexify('kluster_????'),
            'name' => 'Kluster '.fake()->word(),
            'description' => null,
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }
}
