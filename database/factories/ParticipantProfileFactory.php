<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ParticipantProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParticipantProfile>
 */
class ParticipantProfileFactory extends Factory
{
    protected $model = ParticipantProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => UserFactory::new(),
            'nip' => null,
            'nik' => fake()->numerify('################'),
            'nrp' => null,
            'gender' => null,
            'last_education' => 'S-1/Sarjana',
            'exam_number' => fake()->unique()->numerify('0########'),
            'employment' => 'Swasta',
        ];
    }
}
