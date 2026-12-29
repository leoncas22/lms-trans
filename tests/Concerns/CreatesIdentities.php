<?php

namespace Tests\Concerns;

use App\Enums\CompanyRole;
use App\Enums\PlatformRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\Tenancy\CompanyContext;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

trait CreatesIdentities
{
    protected function company(string $name = 'PT Contoh A'): Company
    {
        return Company::factory()->create(['name' => $name]);
    }

    protected function userWithTwoFactor(): User
    {
        return User::factory()->withTwoFactor()->create();
    }

    protected function member(Company $company, CompanyRole|array $roles = CompanyRole::Employee, ?User $user = null): CompanyMembership
    {
        return CompanyMembership::factory()
            ->for($company)
            ->for($user ?? User::factory()->withTwoFactor())
            ->withRoles(...(is_array($roles) ? $roles : [$roles]))
            ->create();
    }

    protected function superAdmin(): User
    {
        $user = $this->userWithTwoFactor();
        $user->platformRoleAssignments()->forceCreate(['role' => PlatformRole::SuperAdmin]);

        return $user;
    }

    /** Signs in and selects the company, exactly as the browser would. */
    protected function workIn(CompanyMembership $membership): static
    {
        $this->actingAs($membership->user);
        $this->post(route('companies.select', $membership->company))->assertRedirect();

        return $this;
    }

    protected function enterContext(CompanyMembership $membership): CompanyContext
    {
        $context = app(CompanyContext::class);
        $context->enter($membership);

        return $context;
    }

    protected function confirmPassword(): static
    {
        return $this->withSession(['auth.password_confirmed_at' => now()->unix()]);
    }

    protected function secretOf(User $user): string
    {
        return Fortify::currentEncrypter()->decrypt($user->fresh()->two_factor_secret);
    }

    /** A code the server has not seen yet: each call forgets the replay protection of the previous one. */
    protected function codeFor(User $user): string
    {
        cache()->flush();
        app()->forgetInstance(TwoFactorAuthenticationProvider::class);

        return app(Google2FA::class)->getCurrentOtp($this->secretOf($user));
    }
}
