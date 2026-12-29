<?php

namespace App\Actions\Organization;

use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Validation\ValidationException;

/**
 * The form offered active departments and positions only, but one may have been archived since. Call this after
 * locking the company. A record keeps what it already has, archived or not.
 */
final class EnsurePlacementIsActive
{
    /**
     * @param  array<string, mixed>  $details
     *
     * @throws ValidationException
     */
    public function handle(array $details, CompanyMembership|Position|null $current = null): void
    {
        foreach (['department' => Department::class, 'position' => Position::class] as $field => $model) {
            $id = $details["{$field}_id"] ?? null;

            if ($id !== null && $id !== $current?->getAttribute("{$field}_id") && ! $model::query()->active()->whereKey($id)->exists()) {
                throw ValidationException::withMessages([$field => __('validation.exists', ['attribute' => __('validation.attributes.'.$field)])]);
            }
        }
    }
}
