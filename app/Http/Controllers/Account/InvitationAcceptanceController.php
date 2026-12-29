<?php

namespace App\Http\Controllers\Account;

use App\Actions\Organization\AcceptInvitation;
use App\Enums\InvitationState;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Http\Requests\Account\RegisterInvitedPersonRequest;
use App\Models\Invitation;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * The person has no company yet, so invitations are found by the hash of their token, which is unique. The
 * session keeps only that hash. Opening the link changes nothing: mail scanners open links too.
 */
class InvitationAcceptanceController extends Controller
{
    private const SESSION_KEY = 'invitation.token_hash';

    public function open(Request $request, #[\SensitiveParameter] string $token): RedirectResponse
    {
        $request->session()->put(self::SESSION_KEY, Invitation::hashToken($token));

        return redirect()->route('invitation.show');
    }

    public function show(Request $request): View
    {
        $invitation = $this->invitation($request);
        $user = $request->user();

        if ($invitation !== null && SetLocale::chosen($request) === null) {
            app()->setLocale($invitation->company->locale);
        }

        $problem = match (true) {
            $invitation === null => 'INVALID',
            $invitation->state() !== InvitationState::Pending => $invitation->state()->value,
            ! $invitation->company->isActive() => 'INACTIVE',
            default => null,
        };

        if ($problem !== null) {
            return view('auth.invitation-unusable', ['problem' => $problem]);
        }

        $hasAccount = User::query()->where('email', $invitation->email)->exists();

        // After signing in, the person comes back here to accept.
        if ($user === null && $hasAccount) {
            redirect()->setIntendedUrl(route('invitation.show'));
        }

        return view('auth.invitation', [
            'invitation' => $invitation,
            'step' => match (true) {
                $user === null => $hasAccount ? 'sign-in' : 'register',
                strtolower($user->email) === $invitation->email => 'accept',
                default => 'other-account',
            },
        ]);
    }

    public function accept(Request $request, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        $acceptInvitation->withAccount($this->invitationOrFail($request), $request->user());

        return $this->welcome($request);
    }

    public function register(RegisterInvitedPersonRequest $request, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        $user = $acceptInvitation->withNewAccount($this->invitationOrFail($request), $request->validated('name'), $request->validated('password'));

        Auth::login($user);
        $request->session()->regenerate();

        return $this->welcome($request);
    }

    private function welcome(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('home')->with('status', __('invitations.accept.done'));
    }

    private function invitation(Request $request): ?Invitation
    {
        $tokenHash = $request->session()->get(self::SESSION_KEY);

        return $tokenHash === null ? null : Invitation::query()->withoutGlobalScope(CompanyScope::class)
            ->where('token_hash', $tokenHash)
            ->with(['company', 'roles' => fn ($roles) => $roles->withoutGlobalScope(CompanyScope::class)])
            ->first();
    }

    /**
     * @throws ValidationException
     */
    private function invitationOrFail(Request $request): Invitation
    {
        return $this->invitation($request)
            ?? throw ValidationException::withMessages(['invitation' => __('invitations.accept.errors.not_usable')])->redirectTo(route('invitation.show'));
    }
}
