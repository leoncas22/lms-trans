<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\ChangeEmail;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ChangeEmailRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailChangeController extends Controller
{
    public function __construct(private ChangeEmail $changeEmail) {}

    public function store(ChangeEmailRequest $request): RedirectResponse
    {
        $this->changeEmail->request($request->user(), $request->validated('email'));

        return $this->back('status', __('account.email.requested', ['email' => $request->validated('email')]));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->changeEmail->cancel($request->user());

        return $this->back('status', __('account.email.cancelled'));
    }

    public function confirm(Request $request, string $hash): RedirectResponse
    {
        return $this->changeEmail->confirm($request->user(), $hash, $request->session()->getId())
            ? $this->back('status', __('account.email.changed'))
            : $this->back('warning', __('account.email.not_usable'));
    }

    private function back(string $kind, string $message): RedirectResponse
    {
        return redirect()->route('account.profile')->with($kind, $message);
    }
}
