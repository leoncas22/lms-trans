<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Models\Department;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Audit\FieldChanges;
use App\Support\Tenancy\CompanyContext;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;

final class SaveDepartment
{
    public function __construct(private CompanyContext $context, private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * @param  array{code: string, name: string, description: ?string}  $details
     */
    public function handle(Department $department, array $details, User $actor): Department
    {
        return DB::transaction(function () use ($department, $details, $actor) {
            $this->lock->company($this->context->idOrFail());
            $department = $department->exists ? $department->newQuery()->findOrFail($department->id) : $department;
            $event = $department->exists ? AuditEvent::DepartmentUpdated : AuditEvent::DepartmentCreated;
            $department->fill($details);
            $changes = FieldChanges::of($department, ['code', 'name', 'description']);

            if ($changes !== []) {
                $department->save();
                $this->audit->record($event, $actor, $department->company_id, $department, $changes);
            }

            return $department;
        });
    }
}
