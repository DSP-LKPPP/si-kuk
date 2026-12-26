<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Support\SupportTicketCategory;
use App\Enums\Support\SupportTicketStatus;
use App\Models\SupportTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicket>
 */
class SupportTicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(SupportTicketCategory::cases()),
            'subject' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'status' => SupportTicketStatus::New,
        ];
    }
}
