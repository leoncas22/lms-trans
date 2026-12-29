<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SuspendMembership
{
    public function __construct(private EnsureCompanyKeepsAnAdmin $ensureCompanyKeepsAnAdmin, private AuditLogger $audit) {}

    /**
     * Takes effect on the person's next request. Their other companies are not affected.
     *
     * @throws ValidationException
     */
    public function handle(CompanyMembership $membership, User $actor): void
    {
        DB::transaction(function () use ($membership, $actor) {
            $membership = CompanyMembership::query()->lockForUpdate()->with('roles')->findOrFail($membership->id);

            if ($membership->status !== MembershipStatus::Active) {
                return;
            }

            if ($membership->hasRole(CompanyRole::CompanyAdmin)) {
                $this->ensureCompanyKeepsAnAdmin->handle($membership);
            }

            $membership->forceFill(['status' => MembershipStatus::Suspended, 'suspended_at' => now()])->save();
            $this->audit->record(AuditEvent::MembershipSuspended, $actor, $membership->company_id, $membership);
        });
    }
}
