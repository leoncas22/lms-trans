<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReactivateMembership
{
    public function __construct(private EnsureActorManagesAdmins $ensureActorManagesAdmins, private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(CompanyMembership $membership, User $actor): void
    {
        DB::transaction(function () use ($membership, $actor) {
            $membership = $this->lock->membership($membership);

            if ($membership->status !== MembershipStatus::Suspended) {
                return;
            }

            if ($membership->hasRole(CompanyRole::CompanyAdmin)) {
                $this->ensureActorManagesAdmins->handle($actor);
            }

            $membership->forceFill(['status' => MembershipStatus::Active, 'suspended_at' => null])->save();
            $this->audit->record(AuditEvent::MembershipReactivated, $actor, $membership->company_id, $membership);
        });
    }
}
