<?php

namespace Database\Factories;

use App\Enums\CatalogStatus;
use App\Models\Company;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'code' => fake()->unique()->bothify('??####'),
            'name' => 'Department '.fake()->unique()->numerify('####'),
            'status' => CatalogStatus::Active,
        ];
    }

    public function archived(): static
    {
        return $this->state(['status' => CatalogStatus::Archived, 'archived_at' => now()]);
    }
}
