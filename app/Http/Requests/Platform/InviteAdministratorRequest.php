<?php

namespace App\Http\Requests\Platform;

use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\Invitation;
use Illuminate\Foundation\Http\FormRequest;

class InviteAdministratorRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return $this->user()->can('manageAdministrators', $this->route('company'));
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
            'valid_days' => ['required', 'integer', 'between:1,'.Invitation::MAX_VALID_DAYS],
        ];
    }
}
