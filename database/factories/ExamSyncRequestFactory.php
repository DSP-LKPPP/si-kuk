<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Models\ExamSyncRequest;
use App\Support\RespondentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSyncRequest>
 */
class ExamSyncRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => UserFactory::new(),
            'respondent_type' => RespondentType::PESERTA,
            'exam_scheme' => ExamScheme::LevelOne,
            'delivery_mode' => TukType::Mandiri->value,
            'exam_date' => today(),
            'organizer_name' => fake()->company(),
            'identity_number' => fake()->numerify('################'),
        ];
    }
}
