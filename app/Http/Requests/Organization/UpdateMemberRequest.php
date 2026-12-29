<?php

namespace App\Http\Requests\Organization;

use App\Enums\EmploymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    use EmploymentFields;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('member'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->employmentRules($this->route('member')),
            'employment_status' => ['nullable', Rule::enum(EmploymentStatus::class)],
            'hired_on' => ['nullable', 'date_format:Y-m-d', 'after:1950-01-01', 'before:2100-01-01'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function changes(): array
    {
        return [...$this->employment(), ...$this->safe()->only(['employment_status', 'hired_on'])];
    }
}
