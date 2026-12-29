<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\BreakGlassGrant;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class CompanyBreakGlassController extends Controller
{
    public function __invoke(CompanyContext $context): View
    {
        Gate::authorize('viewAny', BreakGlassGrant::class);

        return view('companies.break-glass', [
            'grants' => BreakGlassGrant::query()->where('company_id', $context->idOrFail())
                ->with(['company', 'requester'])->latest('requested_at')->latest('id')->paginate(10),
        ]);
    }
}
