<?php

namespace Database\Factories;

use App\Enums\BreakGlassArea;
use App\Enums\BreakGlassCategory;
use App\Enums\BreakGlassDecision;
use App\Models\BreakGlassGrant;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BreakGlassGrant>
 */
class BreakGlassGrantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'requested_by' => User::factory(),
            'reason_category' => BreakGlassCategory::Support,
            'reason' => 'The company asked for help with its member list.',
            'scopes' => [BreakGlassArea::People],
            'access_level' => 'READ_ONLY',
            'duration_minutes' => 60,
            'is_emergency' => false,
            'requested_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'decision' => BreakGlassDecision::Approved,
            'decided_by' => User::factory(),
            'decided_at' => now(),
        ]);
    }

    public function active(): static
    {
        return $this->approved()->state(fn () => ['started_at' => now(), 'expires_at' => now()->addMinutes(60)]);
    }
}
