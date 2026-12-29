<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\CatalogStatus;
use App\Enums\MembershipStatus;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Archives and restores departments and positions. History keeps pointing at them, so they are never deleted. */
final class ChangeCatalogStatus
{
    public function __construct(private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function archive(Department|Position $record, User $actor): void
    {
        $this->change($record, CatalogStatus::Archived, $actor, function (Department|Position $record) {
            $members = $record->memberships()->where('status', '!=', MembershipStatus::Ended)->count();

            if ($members > 0) {
                $this->refuse(trans_choice('companies.errors.archive_with_members', $members));
            }

            if ($record instanceof Department && Position::query()->active()->where('department_id', $record->id)->exists()) {
                $this->refuse(__('companies.errors.archive_with_positions'));
            }
        });
    }

    /**
     * @throws ValidationException
     */
    public function restore(Department|Position $record, User $actor): void
    {
        $this->change($record, CatalogStatus::Active, $actor, function (Department|Position $record) {
            if ($record instanceof Position && $record->department?->isActive() === false) {
                $this->refuse(__('companies.errors.restore_department_first'));
            }
        });
    }

    private function change(Department|Position $record, CatalogStatus $status, User $actor, callable $check): void
    {
        DB::transaction(function () use ($record, $status, $actor, $check) {
            $this->lock->company($record->company_id);
            $record = $record->newQuery()->lockForUpdate()->findOrFail($record->id);

            if ($record->status === $status) {
                return;
            }

            $check($record);
            $isArchived = $status === CatalogStatus::Archived;
            $record->forceFill(['status' => $status, 'archived_at' => $isArchived ? now() : null])->save();

            $event = match (true) {
                $record instanceof Department => $isArchived ? AuditEvent::DepartmentArchived : AuditEvent::DepartmentRestored,
                default => $isArchived ? AuditEvent::PositionArchived : AuditEvent::PositionRestored,
            };
            $this->audit->record($event, $actor, $record->company_id, $record);
        });
    }

    /**
     * @throws ValidationException
     */
    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['record' => $message]);
    }
}
