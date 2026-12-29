<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Platform\ChangeCompanyLogo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\UploadCompanyLogoRequest;
use App\Models\Company;
use App\Support\CompanyLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyLogoController extends Controller
{
    public function show(Company $company): StreamedResponse
    {
        Gate::authorize('view', $company);

        return CompanyLogo::response($company);
    }

    public function store(UploadCompanyLogoRequest $request, Company $company, ChangeCompanyLogo $changeLogo): RedirectResponse
    {
        $changeLogo->replace($company, $request->file('logo'), $request->user());

        return redirect()->route('platform.companies.edit', $company)->with('status', __('platform.companies.flash.logo_saved'));
    }

    public function destroy(Request $request, Company $company, ChangeCompanyLogo $changeLogo): RedirectResponse
    {
        Gate::authorize('update', $company);
        $changeLogo->remove($company, $request->user());

        return redirect()->route('platform.companies.edit', $company)->with('status', __('platform.companies.flash.logo_removed'));
    }
}
