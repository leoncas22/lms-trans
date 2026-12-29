<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Audit\FieldChanges;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;

final class UpdateMembership
{
    public function __construct(private CompanyLock $lock, private EnsurePlacementIsActive $ensurePlacementIsActive, private AuditLogger $audit) {}

    /**
     * Changes the data this company keeps about the person. The global account is not touched.
     *
     * @param  array{display_name: ?string, employee_number: ?string, department_id: ?int, position_id: ?int, employment_status: ?string, hired_on: ?string}  $details
     */
    public function handle(CompanyMembership $membership, array $details, User $actor): void
    {
        DB::transaction(function () use ($membership, $details, $actor) {
            $membership = $this->lock->membership($membership);
            $this->ensurePlacementIsActive->handle($details, $membership);
            $before = ['hired_on' => $membership->hired_on?->toDateString()];
            $membership->forceFill($details);
            $changes = FieldChanges::of($membership, ['display_name', 'employee_number', 'employment_status', 'hired_on']);

            if (isset($changes['hired_on'])) {
                $changes['hired_on'] = ['before' => $before['hired_on'], 'after' => $membership->hired_on?->toDateString()];
            }

            // Names, not numbers: the entry must still make sense after the department was renamed.
            foreach (['department' => Department::class, 'position' => Position::class] as $field => $model) {
                if ($membership->isDirty("{$field}_id")) {
                    $names = $model::query()->whereKey(array_filter([$membership->getOriginal("{$field}_id"), $membership->{"{$field}_id"}]))->pluck('name', 'id');
                    $changes[$field] = ['before' => $names->get($membership->getOriginal("{$field}_id")), 'after' => $names->get($membership->{"{$field}_id"})];
                }
            }

            if ($changes === []) {
                return;
            }

            $membership->save();
            $this->audit->record(AuditEvent::MembershipUpdated, $actor, $membership->company_id, $membership, $changes);
        });
    }
}
