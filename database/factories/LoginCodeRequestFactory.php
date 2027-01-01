<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Security\LoginCodeRequestStatus;
use App\Models\LoginCodeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoginCodeRequest>
 */
class LoginCodeRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'user_id' => null,
            'status' => LoginCodeRequestStatus::Pending,
            'ip_address' => '127.0.0.1',
        ];
    }
}
