<?php

namespace App\Actions\Organization;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Queries\Organization\ActiveCompanyAdmins;
use Illuminate\Validation\ValidationException;

final class EnsureCompanyKeepsAnAdmin
{
    public function __construct(private ActiveCompanyAdmins $admins) {}

    /**
     * Call inside a transaction, before taking admin rights away. The lock on the company row stops two admins
     * from removing each other at the same moment.
     *
     * @throws ValidationException
     */
    public function handle(CompanyMembership $membership): void
    {
        Company::query()->whereKey($membership->company_id)->lockForUpdate()->sole();

        if (! $this->admins->exist($membership->company_id, exceptMembershipId: $membership->id)) {
            throw ValidationException::withMessages(['membership' => __('companies.errors.last_admin')]);
        }
    }
}
