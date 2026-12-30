<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\IssueHandler;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IssueHandler>
 */
class IssueHandlerFactory extends Factory
{
    protected $model = IssueHandler::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->unique()->name(), 'user_id' => null, 'is_selectable' => false];
    }

    public function selectable(): static
    {
        return $this->state(['is_selectable' => true]);
    }
}
