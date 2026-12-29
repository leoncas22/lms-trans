<?php

namespace App\Http\Requests\Platform;

use App\Http\Middleware\SetLocale;
use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Creates a company, or changes the one in the address. */
class SaveCompanyRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        $company = $this->route('company');

        return $company === null ? $this->user()->can('create', Company::class) : $this->user()->can('update', $company);
    }

    protected function prepareForValidation(): void
    {
        $this->uppercase('company_code');
        $this->lowercase('email', 'admin_email');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/', Rule::unique(Company::class, 'code')->ignore($this->route('company'))],
            'email' => ['nullable', ...$this->emailRules()],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+(][0-9 ()+.-]{4,}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'timezone'],
            'locale' => ['required', Rule::in(SetLocale::LOCALES)],
            'admin_email' => [Rule::excludeIf($this->route('company') !== null), 'nullable', ...$this->emailRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['company_code.regex' => __('validation.code_format'), 'phone.regex' => __('validation.phone_format')];
    }

    /**
     * @return array<string, mixed>
     */
    public function profile(): array
    {
        $profile = $this->safe()->only(['name', 'email', 'phone', 'address', 'timezone', 'locale']);

        return [...$profile, 'code' => $this->validated('company_code')];
    }
}
