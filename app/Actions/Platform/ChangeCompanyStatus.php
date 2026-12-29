<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ChangeCompanyStatus
{
    public function __construct(private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * Takes effect on the next request of every member, because MembershipResolver accepts active companies
     * only. Nothing is deleted.
     *
     * @throws ValidationException
     */
    public function handle(Company $company, CompanyStatus $status, User $actor): void
    {
        DB::transaction(function () use ($company, $status, $actor) {
            $company = $this->lock->company($company->id);
            $before = $company->status;

            if ($before === $status) {
                return;
            }

            if ($before === CompanyStatus::Archived && $status === CompanyStatus::Suspended) {
                throw ValidationException::withMessages(['status' => __('platform.companies.errors.archived')]);
            }

            $company->forceFill([
                'status' => $status,
                'suspended_at' => $status === CompanyStatus::Suspended ? now() : null,
                'archived_at' => $status === CompanyStatus::Archived ? now() : null,
            ])->save();

            $this->audit->record(AuditEvent::CompanyStatusChanged, $actor, $company->id, $company, [
                'status' => ['before' => $before->value, 'after' => $status->value],
            ]);
        });
    }
}
