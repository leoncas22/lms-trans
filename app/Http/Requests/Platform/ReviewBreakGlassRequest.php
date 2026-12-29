<?php

namespace App\Http\Requests\Platform;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReviewBreakGlassRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('review', $this->route('grant'));
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['note' => ['required', 'string', 'max:2000']];
    }
}
