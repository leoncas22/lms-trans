<?php

namespace App\Http\Requests\Organization;

use App\Enums\CatalogStatus;
use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\Department;
use App\Models\Position;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Creates a position, or changes the one in the address. */
class SavePositionRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        $position = $this->route('position');

        return $position === null ? $this->user()->can('create', Position::class) : $this->user()->can('update', $position);
    }

    protected function prepareForValidation(): void
    {
        $this->uppercase('position_code');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = app(CompanyContext::class)->idOrFail();
        $position = $this->route('position');

        return [
            'position_code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/', Rule::unique('positions', 'code')->where('company_id', $companyId)->ignore($position?->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'department' => ['nullable', 'string', Rule::exists('departments', 'public_id')
                ->where(fn ($query) => $query->where('company_id', $companyId)
                    ->where(fn ($query) => $query->where('status', CatalogStatus::Active->value)->orWhere('id', $position?->department_id)))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['position_code.regex' => __('validation.code_format')];
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['code' => $this->validated('position_code'), 'name' => $this->validated('name'), 'description' => $this->validated('description')];
    }

    public function department(): ?Department
    {
        return $this->validated('department') === null ? null : Department::query()->where('public_id', $this->validated('department'))->sole();
    }
}
