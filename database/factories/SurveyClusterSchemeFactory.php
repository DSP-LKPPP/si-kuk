<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SurveyClusterScheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurveyClusterScheme>
 */
class SurveyClusterSchemeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'skema_'.fake()->unique()->lexify('??????'),
            'name' => 'Skema '.fake()->words(2, true),
            'audience' => fake()->randomElement(array_keys(SurveyClusterScheme::AUDIENCES)),
            'questionnaire_level_id' => null,
            'scale_max' => 5,
            'numbering' => SurveyClusterScheme::NUMBERING_ITEM,
            'description' => null,
            'settings' => [],
            'is_active' => true,
        ];
    }
}
