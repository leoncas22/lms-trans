<?php

namespace App\Queries\Organization;

use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Eloquent\Builder;

/** The departments and positions a form or filter offers, as public identifier => name. */
final class EmploymentOptions
{
    /**
     * @return array<string, string>
     */
    public function departments(?int $assigned = null): array
    {
        return $this->selectable(Department::query(), $assigned)->pluck('name', 'public_id')->all();
    }

    /**
     * @return array<string, string>
     */
    public function positions(?int $assigned = null): array
    {
        return $this->selectable(Position::query()->with('department'), $assigned)->get()
            ->mapWithKeys(fn (Position $position) => [$position->public_id => $position->department === null ? $position->name : "{$position->name} ({$position->department->name})"])
            ->all();
    }

    /** An archived record is offered only to the person who still has it. */
    private function selectable(Builder $query, ?int $assigned): Builder
    {
        return $query->where(fn (Builder $query) => $query->active()->orWhere('id', $assigned))->orderBy('name');
    }
}
