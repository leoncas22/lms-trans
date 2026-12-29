<?php

namespace Database\Factories;

use App\Enums\CatalogStatus;
use App\Models\Company;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Position>
 */
class PositionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'code' => fake()->unique()->bothify('??####'),
            'name' => 'Position '.fake()->unique()->numerify('####'),
            'status' => CatalogStatus::Active,
        ];
    }

    public function archived(): static
    {
        return $this->state(['status' => CatalogStatus::Archived, 'archived_at' => now()]);
    }
}
