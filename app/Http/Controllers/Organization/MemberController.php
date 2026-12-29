<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\CompanyMembership;
use Illuminate\Contracts\View\View;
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

        return view('companies.members.show', ['member' => $member->load(['user', 'roles'])]);
    }
}
