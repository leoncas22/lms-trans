<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\CompanyMembership;
use App\Models\CompanyMembershipRole;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Has no screen yet. The people module of the next phase is its caller. */
final class SyncMembershipRoles
{
    public function __construct(private EnsureCompanyKeepsAnAdmin $ensureCompanyKeepsAnAdmin, private AuditLogger $audit) {}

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
            $membership = CompanyMembership::query()->lockForUpdate()->with('roles')->findOrFail($membership->id);
            $before = $membership->roles->map(fn (CompanyMembershipRole $assigned) => $assigned->role->value)->sort()->values()->all();
            $after = collect($roles)->map(fn (CompanyRole $role) => $role->value)->unique()->sort()->values()->all();

            if ($before === $after) {
                return;
            }

            if ($membership->hasRole(CompanyRole::CompanyAdmin) && ! in_array(CompanyRole::CompanyAdmin, $roles, true)) {
                $this->ensureCompanyKeepsAnAdmin->handle($membership);
            }

            $membership->roles->reject(fn (CompanyMembershipRole $assigned) => in_array($assigned->role->value, $after, true))->each->delete();

            foreach (array_diff($after, $before) as $role) {
                $membership->roles()->forceCreate(['role' => $role, 'granted_by' => $actor->id]);
            }

            $this->audit->record(AuditEvent::MembershipRolesChanged, $actor, $membership->company_id, $membership, ['before' => $before, 'after' => $after]);
        });
    }
}
