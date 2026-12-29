<?php

namespace App\Http\Requests\Platform;

use App\Enums\BreakGlassArea;
use App\Enums\BreakGlassCategory;
use App\Models\BreakGlassGrant;
use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RequestBreakGlassRequest extends FormRequest
{
    use ConfirmsIdentity;

    public function authorize(): bool
    {
        return $this->user()->can('create', BreakGlassGrant::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company' => ['required', 'string', Rule::exists(Company::class, 'public_id')],
            'category' => ['required', Rule::enum(BreakGlassCategory::class)],
            'reason' => ['required', 'string', 'min:20', 'max:2000'],
            'reference' => ['nullable', 'string', 'max:255'],
            'areas' => ['required', 'array'],
            'areas.*' => [Rule::enum(BreakGlassArea::class), 'distinct'],
            'emergency' => ['boolean', Rule::prohibitedIf(fn () => $this->boolean('emergency') && $this->input('category') !== BreakGlassCategory::SecurityIncident->value)],
            'duration' => ['required', 'integer', 'min:5', 'max:'.($this->boolean('emergency') ? BreakGlassGrant::MAX_EMERGENCY_MINUTES : BreakGlassGrant::MAX_MINUTES)],
            ...$this->identityRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['emergency.prohibited' => __('platform.break_glass.errors.emergency_category')];
    }
}
