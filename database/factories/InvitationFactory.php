<?php

namespace Database\Factories;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\InvitationRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'email' => fake()->unique()->numerify('invited-######@example.com'),
            'token_hash' => Invitation::hashToken(Str::random(64)),
            'valid_days' => 7,
            'sent_at' => now(),
            'expires_at' => now()->addDays(7),
            'invited_by' => User::factory(),
        ];
    }

    public function withToken(string $token): static
    {
        return $this->state(['token_hash' => Invitation::hashToken($token)]);
    }

    public function withRoles(CompanyRole ...$roles): static
    {
        return $this->afterCreating(function (Invitation $invitation) use ($roles) {
            $assigned = array_map(fn (CompanyRole $role) => InvitationRole::query()->forceCreate([
                'company_id' => $invitation->company_id,
                'invitation_id' => $invitation->id,
                'role' => $role,
            ]), $roles);

            $invitation->setRelation('roles', $invitation->newCollection($assigned));
        });
    }

    public function expired(): static
    {
        return $this->state(['sent_at' => now()->subDays(8), 'expires_at' => now()->subDay()]);
    }

    public function revoked(): static
    {
        return $this->state(['revoked_at' => now()]);
    }
}
