<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Organization\CreateInvitation;
use App\Actions\Organization\ReactivateMembership;
use App\Actions\Organization\ResendInvitation;
use App\Actions\Organization\RevokeInvitation;
use App\Actions\Organization\SuspendMembership;
use App\Actions\Platform\RevokeCompanyAdmin;
use App\Enums\CompanyRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\InviteAdministratorRequest;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Queries\Organization\ActiveCompanyAdmins;
use App\Queries\Platform\CompanyAdministrators;
use App\Queries\Platform\CompanyHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** The parameters are plain identifiers, because route model binding needs a company context for these models. */
class CompanyAdministratorController extends Controller
{
    public function __construct(private CompanyAdministrators $administrators) {}

    public function index(Company $company, ActiveCompanyAdmins $activeAdmins, CompanyHistory $history): View
    {
        Gate::authorize('manageAdministrators', $company);

        return view('platform.companies.administrators', [
            'company' => $company,
            'administrators' => $this->administrators->memberships($company)->orderBy('id')->get(),
            'invitations' => $this->administrators->invitations($company)->latest('id')->limit(20)->get(),
            'hasActiveAdmin' => $activeAdmins->exist($company->id),
            'history' => $history->ofAdministrators($company)->paginate(10),
        ]);
    }

    public function store(InviteAdministratorRequest $request, Company $company, CreateInvitation $createInvitation): RedirectResponse
    {
        $invitation = $createInvitation->handle($company, $request->user(), $request->validated('email'), [CompanyRole::CompanyAdmin], $request->integer('valid_days'));

        return $this->back($company, __('invitations.flash.created', ['email' => $invitation->email]));
    }

    public function resend(Request $request, Company $company, string $invitation, ResendInvitation $resend): RedirectResponse
    {
        $invitation = $this->invitation($company, $invitation);
        $resend->handle($invitation, $request->user());

        return $this->back($company, __('invitations.flash.resent', ['email' => $invitation->email]));
    }

    public function revokeInvitation(Request $request, Company $company, string $invitation, RevokeInvitation $revoke): RedirectResponse
    {
        $invitation = $this->invitation($company, $invitation);
        $revoke->handle($invitation, $request->user());

        return $this->back($company, __('invitations.flash.revoked', ['email' => $invitation->email]));
    }

    public function suspend(Request $request, Company $company, string $administrator, SuspendMembership $suspend): RedirectResponse
    {
        $membership = $this->membership($company, $administrator);
        $suspend->handle($membership, $request->user());

        return $this->back($company, __('companies.members.suspended', ['name' => $membership->name()]));
    }

    public function reactivate(Request $request, Company $company, string $administrator, ReactivateMembership $reactivate): RedirectResponse
    {
        $membership = $this->membership($company, $administrator);
        $reactivate->handle($membership, $request->user());

        return $this->back($company, __('companies.members.reactivated', ['name' => $membership->name()]));
    }

    public function revoke(Request $request, Company $company, string $administrator, RevokeCompanyAdmin $revoke): RedirectResponse
    {
        $membership = $this->membership($company, $administrator);
        $revoke->handle($membership, $request->user());

        return $this->back($company, __('platform.companies.flash.admin_revoked', ['name' => $membership->name()]));
    }

    private function membership(Company $company, string $publicId): CompanyMembership
    {
        Gate::authorize('manageAdministrators', $company);

        return $this->administrators->memberships($company)->where('public_id', $publicId)->firstOrFail();
    }

    private function invitation(Company $company, string $publicId): Invitation
    {
        Gate::authorize('manageAdministrators', $company);

        return $this->administrators->invitations($company)->where('public_id', $publicId)->firstOrFail();
    }

    private function back(Company $company, string $message): RedirectResponse
    {
        return redirect()->route('platform.companies.administrators.index', $company)->with('status', $message);
    }
}
