<?php

namespace App\Http\Requests\Platform;

use App\Actions\Account\VerifySecondFactor;

/** Asks for the password and a second factor in the same form. The code is used only when all else is valid. */
trait ConfirmsIdentity
{
    /**
     * @return array<string, list<mixed>>
     */
    private function identityRules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password:web'],
            'code' => ['required', 'string', 'max:50'],
        ];
    }

    protected function passedValidation(): void
    {
        app(VerifySecondFactor::class)->handle($this->user(), $this->string('code')->toString());
    }
}
