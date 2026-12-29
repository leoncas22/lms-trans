<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Audit\FieldChanges;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;

final class UpdateCompany
{
    public function __construct(private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $profile
     */
    public function handle(Company $company, array $profile, User $actor): void
    {
        DB::transaction(function () use ($company, $profile, $actor) {
            $company = $this->lock->company($company->id)->fill($profile);
            $changes = FieldChanges::of($company, $company->getFillable());

            if ($changes === []) {
                return;
            }

            $company->save();
            $this->audit->record(AuditEvent::CompanyUpdated, $actor, $company->id, $company, $changes);
        });
    }
}
