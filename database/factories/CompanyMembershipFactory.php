<?php

namespace Database\Factories;

use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyMembershipRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyMembership>
 */
class CompanyMembershipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => User::factory(),
            'status' => MembershipStatus::Active,
            'joined_at' => now(),
        ];
    }

    public function withRoles(CompanyRole ...$roles): static
    {
        return $this->afterCreating(function (CompanyMembership $membership) use ($roles) {
            $assigned = array_map(fn (CompanyRole $role) => CompanyMembershipRole::query()->forceCreate([
                'company_id' => $membership->company_id,
                'company_membership_id' => $membership->id,
                'role' => $role,
            ]), $roles);

            $membership->setRelation('roles', $membership->newCollection($assigned));
        });
    }

    public function suspended(): static
    {
        return $this->state(['status' => MembershipStatus::Suspended, 'suspended_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }
}
