<?php

namespace App\Http\Controllers\Organization;

use App\Actions\Organization\SelectCompany;
use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\ActiveCompanySession;
use App\Support\Tenancy\MembershipResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompanySelectionController extends Controller
{
    public function index(Request $request, MembershipResolver $memberships, ActiveCompanySession $activeCompany): View
    {
        return view('companies.index', [
            'memberships' => $memberships->usable($request->user()),
            'activeMembershipId' => $activeCompany->membershipId(),
        ]);
    }

    /** The company comes from the address and counts only if this person has a usable membership there. */
    public function store(Request $request, string $company, MembershipResolver $memberships, SelectCompany $selectCompany, AuditLogger $audit): RedirectResponse
    {
        $membership = $memberships->forCompany($request->user(), $company);

        if ($membership === null) {
            $audit->record(AuditEvent::CompanyAccessRefused, $request->user());
            abort(404);
        }

        $selectCompany->handle($membership);

        // The next page may use the language of the company, so the message has to use it too.
        $locale = SetLocale::chosen($request) ?? $membership->company->locale;

        return redirect()->route('company.home', $membership->company)
            ->with('status', __('companies.switched', ['company' => $membership->company->name], $locale));
    }
}
