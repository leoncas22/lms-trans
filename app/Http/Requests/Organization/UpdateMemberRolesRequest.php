<?php

namespace App\Http\Requests\Organization;

use App\Enums\CompanyRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assignRoles', $this->route('member'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'roles' => [$this->isAdministrator() ? 'nullable' : 'required', 'array'],
            'roles.*' => ['string', 'distinct', Rule::enum(CompanyRole::class)->only(CompanyRole::assignableByCompany())],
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
     * The administrator role is not part of this form. Someone who has it keeps it.
     *
     * @return list<CompanyRole>
     */
    public function roles(): array
    {
        return [
            ...array_map(CompanyRole::from(...), array_values($this->validated('roles') ?? [])),
            ...($this->isAdministrator() ? [CompanyRole::CompanyAdmin] : []),
        ];
    }

    private function isAdministrator(): bool
    {
        return $this->route('member')->hasRole(CompanyRole::CompanyAdmin);
    }
}
