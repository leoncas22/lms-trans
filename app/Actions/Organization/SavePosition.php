<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Audit\FieldChanges;
use App\Support\Tenancy\CompanyContext;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;

final class SavePosition
{
    public function __construct(private EnsurePlacementIsActive $ensurePlacementIsActive, private CompanyContext $context, private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * @param  array{code: string, name: string, description: ?string}  $details
     */
    public function handle(Position $position, array $details, ?Department $department, User $actor): Position
    {
        return DB::transaction(function () use ($position, $details, $department, $actor) {
            $this->lock->company($this->context->idOrFail());
            $position = $position->exists ? $position->newQuery()->findOrFail($position->id) : $position;
            $this->ensurePlacementIsActive->handle(['department_id' => $department?->id], $position);
            $event = $position->exists ? AuditEvent::PositionUpdated : AuditEvent::PositionCreated;
            $previous = $position->department;
            $position->fill($details)->forceFill(['department_id' => $department?->id]);
            $changes = FieldChanges::of($position, ['code', 'name', 'description']);

            if ($previous?->id !== $department?->id) {
                $changes['department'] = ['before' => $previous?->name, 'after' => $department?->name];
            }

            if ($changes !== []) {
                $position->save();
                $this->audit->record($event, $actor, $position->company_id, $position, $changes);
            }

            return $position;
        });
    }
}
