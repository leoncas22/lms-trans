<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\CompanyMembership;
use App\Models\CompanyMembershipRole;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Replaces the roles of a member. The rules hold for every caller, whatever its page checked before. */
final class SyncMembershipRoles
{
    public function __construct(
        private EnsureCompanyKeepsAnAdmin $ensureCompanyKeepsAnAdmin,
        private EnsureActorManagesAdmins $ensureActorManagesAdmins,
        private CompanyLock $lock,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  list<CompanyRole>  $roles
     *
     * @throws ValidationException
     */
    public function handle(CompanyMembership $membership, array $roles, User $actor): void
    {
        if ($roles === []) {
            throw ValidationException::withMessages(['roles' => __('companies.errors.role_required')]);
        }

        DB::transaction(function () use ($membership, $roles, $actor) {
            $membership = $this->lock->membership($membership);
            $before = $membership->roles->map(fn (CompanyMembershipRole $assigned) => $assigned->role->value)->sort()->values()->all();
            $after = collect($roles)->map(fn (CompanyRole $role) => $role->value)->unique()->sort()->values()->all();

            if ($before === $after) {
                return;
            }

            if ($membership->hasRole(CompanyRole::CompanyAdmin) && ! in_array(CompanyRole::CompanyAdmin, $roles, true)) {
                $this->ensureCompanyKeepsAnAdmin->handle($membership);
            }

            if ($membership->user_id === $actor->id) {
                throw ValidationException::withMessages(['roles' => __('companies.errors.own_roles')]);
            }

            if ($membership->hasRole(CompanyRole::CompanyAdmin) !== in_array(CompanyRole::CompanyAdmin, $roles, true)) {
                $this->ensureActorManagesAdmins->handle($actor);
            }

            $membership->roles->reject(fn (CompanyMembershipRole $assigned) => in_array($assigned->role->value, $after, true))->each->delete();

            foreach (array_diff($after, $before) as $role) {
                $membership->roles()->forceCreate(['company_id' => $membership->company_id, 'role' => $role, 'granted_by' => $actor->id]);
            }

            $this->audit->record(AuditEvent::MembershipRolesChanged, $actor, $membership->company_id, $membership, ['before' => $before, 'after' => $after]);
        });
    }
}
