<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

final class ReactivateMembership
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(CompanyMembership $membership, User $actor): void
    {
        DB::transaction(function () use ($membership, $actor) {
            $membership = CompanyMembership::query()->lockForUpdate()->findOrFail($membership->id);

            if ($membership->status !== MembershipStatus::Suspended) {
                return;
            }

            $membership->forceFill(['status' => MembershipStatus::Active, 'suspended_at' => null])->save();
            $this->audit->record(AuditEvent::MembershipReactivated, $actor, $membership->company_id, $membership);
        });
    }
}
