<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;

class StartBreakGlassRequest extends FormRequest
{
    use ConfirmsIdentity;

    public function authorize(): bool
    {
        return $this->user()->can('start', $this->route('grant'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->identityRules();
    }
}
