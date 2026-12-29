<?php

namespace Database\Factories;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'PT Contoh '.fake()->unique()->numerify('####'),
            'code' => fake()->unique()->bothify('??######'),
            'status' => CompanyStatus::Active,
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => CompanyStatus::Suspended, 'suspended_at' => now()]);
    }
}
