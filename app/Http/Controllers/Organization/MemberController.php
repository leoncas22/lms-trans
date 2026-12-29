<?php

namespace App\Http\Controllers\Organization;

use App\Actions\Organization\ReactivateMembership;
use App\Actions\Organization\SuspendMembership;
use App\Actions\Organization\UpdateMembership;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\UpdateMemberRequest;
use App\Models\AuditLog;
use App\Models\CompanyMembership;
use App\Queries\Organization\EmploymentOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MemberController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', CompanyMembership::class);

        return view('companies.members.index');
    }

    public function show(CompanyMembership $member): View
    {
        Gate::authorize('view', $member);

        return view('companies.members.show', [
            'member' => $member->load(['user', 'roles', 'department', 'position']),
            'history' => Gate::allows('viewHistory', $member)
                ? AuditLog::query()->where('company_id', $member->company_id)
                    ->where('subject_type', $member->getMorphClass())->where('subject_id', $member->id)
                    ->whereLike('event', 'membership.%')->with('actor')->latest('id')->paginate(10)
                : null,
        ]);
    }

    public function edit(CompanyMembership $member, EmploymentOptions $options): View
    {
        Gate::authorize('update', $member);

        return view('companies.members.edit', [
            'member' => $member->load(['user', 'department', 'position']),
            'departments' => $options->departments($member->department_id),
            'positions' => $options->positions($member->position_id),
        ]);
    }

    public function update(UpdateMemberRequest $request, CompanyMembership $member, UpdateMembership $updateMembership): RedirectResponse
    {
        $updateMembership->handle($member, $request->changes(), $request->user());

        return $this->backTo($member, __('companies.members.updated'));
    }

    public function suspend(Request $request, CompanyMembership $member, SuspendMembership $suspend): RedirectResponse
    {
        Gate::authorize('suspend', $member);
        $suspend->handle($member, $request->user());

        return $this->backTo($member, __('companies.members.suspended', ['name' => $member->name()]));
    }

    public function reactivate(Request $request, CompanyMembership $member, ReactivateMembership $reactivate): RedirectResponse
    {
        Gate::authorize('reactivate', $member);
        $reactivate->handle($member, $request->user());

        return $this->backTo($member, __('companies.members.reactivated', ['name' => $member->name()]));
    }

    private function backTo(CompanyMembership $member, string $message): RedirectResponse
    {
        return redirect()->route('company.members.show', [$member->company, $member])->with('status', $message);
    }
}
