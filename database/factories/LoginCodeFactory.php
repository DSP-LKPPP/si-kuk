<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LoginCode;
use App\Services\LoginCodeService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<LoginCode>
 */
class LoginCodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'user_id' => null,
            'code_hash' => Hash::make('123456'),
            'created_by' => null,
            'expires_at' => now()->addMinutes(LoginCodeService::VALID_MINUTES),
        ];
    }

    public function locked(): static
    {
        return $this->state(['failed_attempts' => LoginCodeService::MAX_ATTEMPTS, 'locked_at' => now()]);
    }
}
