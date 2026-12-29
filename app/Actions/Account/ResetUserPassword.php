<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

final class ResetUserPassword implements ResetsUserPasswords
{
    /**
     * Also ends the requirement that an emergency lock left behind. The account is read again under a lock: if
     * it was locked after the link was checked, this reset must neither go through nor lift the new requirement.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, #[\SensitiveParameter] array $input): void
    {
        $validated = Validator::make($input, [
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ])->validate();

        DB::transaction(function () use ($user, $validated) {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $current->isActive() || $current->password_reset_required_at != $user->password_reset_required_at) {
                throw ValidationException::withMessages(['email' => __('passwords.token')]);
            }

            if ($current->password_reset_required_at !== null && Hash::check($validated['password'], $current->password)) {
                throw ValidationException::withMessages(['password' => __('auth.reset.not_the_old_one')]);
            }

            $user->forceFill(['password' => $validated['password'], 'password_reset_required_at' => null])->save();
        });
    }
}
