<?php

namespace App\Http\Requests\Organization;

use App\Enums\CompanyRole;
use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\Invitation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateInvitationRequest extends FormRequest
{
    use EmploymentFields, NormalizesInput;

    public function authorize(): bool
    {
        return $this->user()->can('create', Invitation::class);
    }

    protected function prepareForValidation(): void
    {
        $this->lowercase('email');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', ...$this->emailRules()],
            'roles' => ['required', 'array'],
            'roles.*' => ['string', 'distinct', Rule::enum(CompanyRole::class)->only(CompanyRole::assignableByCompany())],
            'valid_days' => ['required', 'integer', 'between:1,'.Invitation::MAX_VALID_DAYS],
            ...$this->employmentRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['roles.required' => __('companies.errors.role_required')];
    }

    /**
     * @return list<CompanyRole>
     */
    public function roles(): array
    {
        return array_map(CompanyRole::from(...), array_values($this->validated('roles')));
    }
}
