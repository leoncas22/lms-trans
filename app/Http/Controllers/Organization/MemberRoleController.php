<?php

namespace App\Http\Controllers\Organization;

use App\Actions\Organization\SyncMembershipRoles;
use App\Enums\CompanyRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\UpdateMemberRolesRequest;
use App\Models\CompanyMembership;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class MemberRoleController extends Controller
{
    public function edit(CompanyMembership $member): View
    {
        Gate::authorize('assignRoles', $member);

        return view('companies.members.roles', [
            'member' => $member->load(['user', 'roles']),
            'assignable' => CompanyRole::assignableByCompany(),
        ]);
    }

    public function update(UpdateMemberRolesRequest $request, CompanyMembership $member, SyncMembershipRoles $syncRoles): RedirectResponse
    {
        $syncRoles->handle($member, $request->roles(), $request->user());

        return redirect()->route('company.members.show', [$member->company, $member])
            ->with('status', __('companies.members.roles_updated', ['name' => $member->name()]));
    }
}
