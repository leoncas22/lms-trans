<?php

namespace App\Http\Controllers\Organization;

use App\Enums\InvitationState;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BreakGlassGrant;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Invitation;
use App\Models\Position;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class CompanyHomeController extends Controller
{
    public function __construct(private CompanyContext $context) {}

    public function __invoke(): View
    {
        $company = $this->context->company();

        return view('companies.home', [
            'membership' => $this->context->membership(),
            'grantsToDecide' => Gate::allows('viewAny', BreakGlassGrant::class)
                ? BreakGlassGrant::query()->where('company_id', $company->id)->get()->filter(fn (BreakGlassGrant $grant) => Gate::allows('decide', $grant) || Gate::allows('review', $grant))->count()
                : 0,
            'numbers' => $this->numbers(),
            'recentEntries' => Gate::allows('viewAny', AuditLog::class)
                ? AuditLog::query()->where('company_id', $company->id)->with('actor')->latest('id')->limit(5)->get()
                : null,
        ]);
    }

    /**
     * Each number links to its list, so it is shown only to someone who may open that list.
     *
     * @return list<array{label: string, number: int, href: string}>
     */
    private function numbers(): array
    {
        $company = $this->context->company();
        $numbers = [];

        if (Gate::allows('viewAny', CompanyMembership::class)) {
            $numbers[] = ['label' => __('companies.home.active_members'), 'number' => CompanyMembership::query()->where('status', MembershipStatus::Active)->count(), 'href' => route('company.members.index', [$company, 'status' => MembershipStatus::Active->value])];
        }

        if (Gate::allows('viewAny', Invitation::class)) {
            $numbers[] = ['label' => __('companies.home.pending_invitations'), 'number' => Invitation::query()->inState(InvitationState::Pending)->count(), 'href' => route('company.invitations.index', [$company, 'state' => InvitationState::Pending->value])];
        }

        if (Gate::allows('viewAny', Department::class)) {
            $numbers[] = ['label' => __('companies.navigation.departments'), 'number' => Department::query()->active()->count(), 'href' => route('company.departments.index', $company)];
        }

        if (Gate::allows('viewAny', Position::class)) {
            $numbers[] = ['label' => __('companies.navigation.positions'), 'number' => Position::query()->active()->count(), 'href' => route('company.positions.index', $company)];
        }

        return $numbers;
    }
}
