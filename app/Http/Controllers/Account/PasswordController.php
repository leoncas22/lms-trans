<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\ChangePassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;

class PasswordController extends Controller
{
    public function __invoke(ChangePasswordRequest $request, ChangePassword $changePassword): RedirectResponse
    {
        $request->session()->regenerate(true);
        $changePassword->handle($request->user(), $request->validated('new_password'), $request->session()->getId());

        return redirect()->route('account.profile')->with('status', __('account.password.changed'));
    }
}
