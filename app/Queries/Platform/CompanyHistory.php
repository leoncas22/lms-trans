<?php

namespace App\Queries\Platform;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyMembership;
use Illuminate\Database\Eloquent\Builder;

/** Audit entries the platform may read without break-glass access. The rest belongs to the company. */
final class CompanyHistory
{
    private const COMPANY_EVENTS = [
        AuditEvent::CompanyCreated,
        AuditEvent::CompanyUpdated,
        AuditEvent::CompanyStatusChanged,
        AuditEvent::CompanyLogoChanged,
        AuditEvent::LastAdministratorLocked,
    ];

    private const MEMBERSHIP_EVENTS = [
        AuditEvent::MembershipCreated,
        AuditEvent::MembershipSuspended,
        AuditEvent::MembershipReactivated,
        AuditEvent::MembershipRolesChanged,
    ];

    public function __construct(private CompanyAdministrators $administrators) {}

    /**
     * @return Builder<AuditLog>
     */
    public function ofCompany(Company $company): Builder
    {
        return $this->entries($company)->whereIn('event', self::COMPANY_EVENTS);
    }

    /**
     * The membership history of the people who are administrators now.
     *
     * @return Builder<AuditLog>
     */
    public function ofAdministrators(Company $company): Builder
    {
        return $this->entries($company)
            ->whereIn('event', self::MEMBERSHIP_EVENTS)
            ->where('subject_type', (new CompanyMembership)->getMorphClass())
            ->whereIn('subject_id', $this->administrators->memberships($company)->pluck('id'));
    }

    /**
     * @return Builder<AuditLog>
     */
    private function entries(Company $company): Builder
    {
        return AuditLog::query()->where('company_id', $company->id)->with('actor')->latest('id');
    }
}
