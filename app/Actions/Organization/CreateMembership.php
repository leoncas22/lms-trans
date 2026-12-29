<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyMembershipRole;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Called when an invitation is accepted. The invitation has already settled who may give these roles. */
final class CreateMembership
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  list<CompanyRole>  $roles
     *
     * @throws ValidationException
     */
    public function handle(Company $company, User $user, array $roles, ?User $actor): CompanyMembership
    {
        if ($roles === []) {
            throw ValidationException::withMessages(['roles' => __('companies.errors.role_required')]);
        }

        if ($user->isSuperAdmin()) {
            throw ValidationException::withMessages(['user' => __('companies.errors.platform_account')]);
        }

        if (CompanyMembership::query()->withoutGlobalScope(CompanyScope::class)->where('company_id', $company->id)->where('user_id', $user->id)->exists()) {
            throw $this->duplicate();
        }

        try {
            return DB::transaction(function () use ($company, $user, $roles, $actor) {
                $membership = CompanyMembership::query()->forceCreate([
                    'company_id' => $company->id,
                    'user_id' => $user->id,
                    'status' => MembershipStatus::Active,
                    'joined_at' => now(),
                ]);

                foreach (array_unique($roles, SORT_REGULAR) as $role) {
                    CompanyMembershipRole::query()->forceCreate([
                        'company_id' => $company->id,
                        'company_membership_id' => $membership->id,
                        'role' => $role,
                        'granted_by' => $actor?->id,
                    ]);
                }

                $this->audit->record(AuditEvent::MembershipCreated, $actor, $company->id, $membership, ['roles' => array_column($roles, 'value')]);

                return $membership;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicate();
        }
    }

    private function duplicate(): ValidationException
    {
        return ValidationException::withMessages(['user' => __('companies.errors.duplicate')]);
    }
}
