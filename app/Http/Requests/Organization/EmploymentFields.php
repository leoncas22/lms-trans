<?php

namespace App\Http\Requests\Organization;

use App\Enums\CatalogStatus;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Position;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The data of a person that belongs to one company. Shared by the member form and the invitation form. */
trait EmploymentFields
{
    /**
     * Validation rules ignore the company scope, so each one names the company itself.
     *
     * @return array<string, mixed>
     */
    private function employmentRules(?CompanyMembership $current = null): array
    {
        $companyId = app(CompanyContext::class)->idOrFail();
        $selectable = fn (string $table, ?int $assigned) => Rule::exists($table, 'public_id')
            ->where(fn ($query) => $query->where('company_id', $companyId)
                ->where(fn ($query) => $query->where('status', CatalogStatus::Active->value)->orWhere('id', $assigned)));

        return [
            'display_name' => ['nullable', 'string', 'max:255'],
            'employee_number' => ['nullable', 'string', 'max:50', Rule::unique('company_memberships', 'employee_number')->where('company_id', $companyId)->ignore($current?->id)],
            'department' => ['nullable', 'string', $selectable('departments', $current?->department_id)],
            'position' => ['nullable', 'string', $selectable('positions', $current?->position_id)],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['department', 'position'])) {
                return;
            }

            $position = $this->selected(Position::class, 'position');

            if ($position?->department_id !== null && $position->department_id !== $this->selected(Department::class, 'department')?->id) {
                $validator->errors()->add('position', __('companies.errors.position_department'));
            }
        }];
    }

    /**
     * @return array{display_name: ?string, employee_number: ?string, department_id: ?int, position_id: ?int}
     */
    public function employment(): array
    {
        return [
            'display_name' => $this->validated('display_name'),
            'employee_number' => $this->validated('employee_number'),
            'department_id' => $this->selected(Department::class, 'department')?->id,
            'position_id' => $this->selected(Position::class, 'position')?->id,
        ];
    }

    /**
     * @template TRecord of Department|Position
     *
     * @param  class-string<TRecord>  $model
     * @return TRecord|null
     */
    private function selected(string $model, string $field): Department|Position|null
    {
        return $this->filled($field) ? $model::query()->where('public_id', $this->input($field))->first() : null;
    }
}
