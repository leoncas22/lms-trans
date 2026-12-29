<?php

namespace App\Http\Requests\Account;

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeLanguageRequest extends FormRequest
{
    /** Open to everyone: it changes only the visitor's own language. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['locale' => ['required', 'string', Rule::in(SetLocale::LOCALES)]];
    }
}
