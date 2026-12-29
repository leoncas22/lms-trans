<?php

namespace App\Http\Controllers\Organization;

use App\Actions\Organization\CreateInvitation;
use App\Actions\Organization\ResendInvitation;
use App\Actions\Organization\RevokeInvitation;
use App\Enums\CompanyRole;
use App\Enums\InvitationState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\CreateInvitationRequest;
use App\Models\Invitation;
use App\Queries\Organization\EmploymentOptions;
use App\Support\Search;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvitationController extends Controller
{
    public function __construct(private CompanyContext $context) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Invitation::class);
        $search = Search::text($request, 'q');
        $state = Search::option($request, 'state', InvitationState::class);

        return view('companies.invitations.index', [
            'company' => $this->context->company(),
            'search' => $search,
            'state' => $state,
            'invitations' => Invitation::query()->with(['roles', 'inviter'])
                ->when($search !== '', fn (Builder $query) => $query->whereLike('email', Search::pattern($search)))
                ->when($state !== null, fn (Builder $query) => $query->inState($state))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(EmploymentOptions $options): View
    {
        Gate::authorize('create', Invitation::class);

        return view('companies.invitations.create', [
            'company' => $this->context->company(),
            'assignable' => CompanyRole::assignableByCompany(),
            'departments' => $options->departments(),
            'positions' => $options->positions(),
        ]);
    }

    public function store(CreateInvitationRequest $request, CreateInvitation $createInvitation): RedirectResponse
    {
        $invitation = $createInvitation->handle(
            company: $this->context->company(),
            actor: $request->user(),
            email: $request->validated('email'),
            roles: $request->roles(),
            validDays: $request->integer('valid_days'),
            employment: $request->employment(),
        );

        return $this->backToList(__('invitations.flash.created', ['email' => $invitation->email]));
    }

    public function resend(Request $request, Invitation $invitation, ResendInvitation $resend): RedirectResponse
    {
        Gate::authorize('manage', $invitation);
        $resend->handle($invitation, $request->user());

        return $this->backToList(__('invitations.flash.resent', ['email' => $invitation->email]));
    }

    public function revoke(Request $request, Invitation $invitation, RevokeInvitation $revoke): RedirectResponse
    {
        Gate::authorize('manage', $invitation);
        $revoke->handle($invitation, $request->user());

        return $this->backToList(__('invitations.flash.revoked', ['email' => $invitation->email]));
    }

    private function backToList(string $message): RedirectResponse
    {
        return redirect()->route('company.invitations.index', $this->context->company())->with('status', $message);
    }
}
