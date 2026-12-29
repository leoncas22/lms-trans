<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\ActiveCompanySession;
use App\Support\Tenancy\MembershipResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Where a person lands after sign-in. A single company is entered directly, several need a choice. */
class HomeController extends Controller
{
    public function __invoke(Request $request, MembershipResolver $memberships, ActiveCompanySession $activeCompany): RedirectResponse
    {
        $request->session()->reflash();

        if ($request->user()->isSuperAdmin()) {
            return redirect()->route('platform.home');
        }

        $usable = $memberships->usable($request->user());
        $membership = $usable->firstWhere('id', $activeCompany->membershipId()) ?? ($usable->count() === 1 ? $usable->first() : null);

        return $membership === null
            ? redirect()->route('companies.index')
            : redirect()->route('company.home', $membership->company);
    }
}
