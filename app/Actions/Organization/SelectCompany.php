<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Models\CompanyMembership;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\ActiveCompanySession;

final class SelectCompany
{
    public function __construct(private ActiveCompanySession $activeCompany, private AuditLogger $audit) {}

    /** The membership must come from MembershipResolver, which has already checked that it is usable. */
    public function handle(CompanyMembership $membership): void
    {
        $previous = $this->activeCompany->membershipId();

        if ($previous === $membership->id) {
            return;
        }

        $this->activeCompany->select($membership->id);
        $membership->user->forceFill(['last_company_id' => $membership->company_id])->save();

        $this->audit->record(
            $previous === null ? AuditEvent::CompanySelected : AuditEvent::CompanySwitched,
            $membership->user,
            $membership->company_id,
            $membership,
        );
    }
}
