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

final class SuspendMembership
{
    public function __construct(
        private EnsureCompanyKeepsAnAdmin $ensureCompanyKeepsAnAdmin,
        private EnsureActorManagesAdmins $ensureActorManagesAdmins,
        private RevokeInvitation $revokeInvitation,
        private CompanyLock $lock,
        private AuditLogger $audit,
    ) {}

    /**
     * Takes effect on the person's next request. Their other companies are not affected. An invitation that is
     * still open in this company ends too, so it cannot be used to come back.
     *
     * @throws ValidationException
     */
    public function handle(CompanyMembership $membership, User $actor): void
    {
        DB::transaction(function () use ($membership, $actor) {
            $membership = $this->lock->membership($membership);

            if ($membership->status !== MembershipStatus::Active) {
                return;
            }

            if ($membership->hasRole(CompanyRole::CompanyAdmin)) {
                $this->ensureCompanyKeepsAnAdmin->handle($membership);
                $this->ensureActorManagesAdmins->handle($actor);
            }

            $membership->forceFill(['status' => MembershipStatus::Suspended, 'suspended_at' => now()])->save();
            $this->audit->record(AuditEvent::MembershipSuspended, $actor, $membership->company_id, $membership);
            $this->revokeInvitation->allFor($membership->company_id, $membership->user->email, $actor);
        });
    }
}
