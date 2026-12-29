<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\BreakGlassGrant;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class CompanyHomeController extends Controller
{
    public function __invoke(CompanyContext $context): View
    {
        return view('companies.home', [
            'membership' => $context->membership(),
            'grantsToDecide' => Gate::allows('viewAny', BreakGlassGrant::class)
                ? BreakGlassGrant::query()->where('company_id', $context->idOrFail())->get()->filter(fn (BreakGlassGrant $grant) => Gate::allows('decide', $grant) || Gate::allows('review', $grant))->count()
                : 0,
        ]);
    }
}
