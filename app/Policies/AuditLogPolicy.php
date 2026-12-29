<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\User;
use App\Support\Tenancy\CompanyContext;

/** Reading only. Nobody may change or delete an entry, and the database refuses it as well. */
final class AuditLogPolicy
{
    public function __construct(private CompanyContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->context->permits($user, CompanyPermission::ViewAuditLog);
    }
}
