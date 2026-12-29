<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Platform\ChangeCompanyStatus;
use App\Actions\Platform\CreateCompany;
use App\Actions\Platform\UpdateCompany;
use App\Enums\CompanyStatus;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\ChangeCompanyStatusRequest;
use App\Http\Requests\Platform\SaveCompanyRequest;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Scopes\CompanyScope;
use App\Queries\Organization\ActiveCompanyAdmins;
use App\Queries\Platform\CompanyAdministrators;
use App\Queries\Platform\CompanyHistory;
use App\Support\Search;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    public function index(Request $request, ActiveCompanyAdmins $activeAdmins): View
    {
        Gate::authorize('viewAny', Company::class);
        $search = Search::text($request, 'q');
        $status = Search::option($request, 'status', CompanyStatus::class);
        $companies = Company::query()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', Search::pattern($search))
                ->orWhereLike('code', Search::pattern($search))
                ->orWhereLike('email', Search::pattern($search))))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderBy('name')->orderBy('id')
            ->paginate(20)->withQueryString();

        return view('platform.companies.index', [
            'companies' => $companies,
            'administered' => $activeAdmins->companiesWith($companies->modelKeys()),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Company::class);

        return view('platform.companies.create');
    }

    public function store(SaveCompanyRequest $request, CreateCompany $createCompany): RedirectResponse
    {
        $company = $createCompany->handle($request->profile(), $request->user(), $request->validated('admin_email'));

        return redirect()->route('platform.companies.show', $company)
            ->with('status', __('platform.companies.flash.created', ['name' => $company->name]));
    }

    public function show(Company $company, ActiveCompanyAdmins $activeAdmins, CompanyAdministrators $administrators, CompanyHistory $history): View
    {
        Gate::authorize('view', $company);

        return view('platform.companies.show', [
            'company' => $company,
            'hasActiveAdmin' => $activeAdmins->exist($company->id),
            'administrators' => $administrators->memberships($company)->count(),
            'activeMembers' => CompanyMembership::query()->withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $company->id)->where('status', MembershipStatus::Active)->count(),
            'history' => $history->ofCompany($company)->paginate(10),
        ]);
    }

    public function edit(Company $company): View
    {
        Gate::authorize('update', $company);

        return view('platform.companies.edit', ['company' => $company]);
    }

    public function update(SaveCompanyRequest $request, Company $company, UpdateCompany $updateCompany): RedirectResponse
    {
        $updateCompany->handle($company, $request->profile(), $request->user());

        return redirect()->route('platform.companies.show', $company)->with('status', __('platform.companies.flash.updated'));
    }

    public function changeStatus(ChangeCompanyStatusRequest $request, Company $company, ChangeCompanyStatus $changeStatus): RedirectResponse
    {
        $status = $request->enum('status', CompanyStatus::class);
        $changeStatus->handle($company, $status, $request->user());

        return redirect()->route('platform.companies.show', $company)
            ->with('status', __('platform.companies.flash.status', ['name' => $company->name, 'status' => $status->label()]));
    }
}
