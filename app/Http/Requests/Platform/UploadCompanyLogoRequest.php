<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadCompanyLogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('company'));
    }

    /**
     * The size in pixels is limited as well: a small file can unpack into an image that fills the memory.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'logo' => [
                'bail', 'required', 'file', 'max:2048', 'mimes:jpg,png,webp', 'extensions:jpg,jpeg,png,webp',
                Rule::dimensions()->minWidth(32)->minHeight(32)->maxWidth(3000)->maxHeight(3000),
            ],
        ];
    }
}
