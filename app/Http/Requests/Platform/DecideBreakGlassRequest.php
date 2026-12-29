<?php

namespace App\Http\Requests\Platform;

use App\Enums\BreakGlassDecision;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DecideBreakGlassRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('decide', $this->route('grant'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['decision' => ['required', Rule::enum(BreakGlassDecision::class)]];
    }

    public function approves(): bool
    {
        return $this->enum('decision', BreakGlassDecision::class) === BreakGlassDecision::Approved;
    }
}
