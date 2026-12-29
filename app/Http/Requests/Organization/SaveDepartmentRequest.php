<?php

namespace App\Http\Requests\Organization;

use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\Department;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Creates a department, or changes the one in the address. */
class SaveDepartmentRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        $department = $this->route('department');

        return $department === null ? $this->user()->can('create', Department::class) : $this->user()->can('update', $department);
    }

    protected function prepareForValidation(): void
    {
        $this->uppercase('department_code');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unique = fn (string $column) => Rule::unique('departments', $column)
            ->where('company_id', app(CompanyContext::class)->idOrFail())->ignore($this->route('department')?->id);

        return [
            'department_code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/', $unique('code')],
            'name' => ['required', 'string', 'max:255', $unique('name')],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['department_code.regex' => __('validation.code_format')];
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['code' => $this->validated('department_code'), 'name' => $this->validated('name'), 'description' => $this->validated('description')];
    }
}
