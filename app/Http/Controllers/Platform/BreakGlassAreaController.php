<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanyMembership;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** Read-only pages. The EnterBreakGlass middleware checks the grant and the area, and records the view. */
class BreakGlassAreaController extends Controller
{
    public function people(CompanyContext $context): View
    {
        Gate::authorize('viewAny', CompanyMembership::class);

        return view('platform.break-glass.people', [
            'grant' => $context->grant(),
            'members' => CompanyMembership::query()->with(['user', 'roles'])->orderBy('id')->paginate(25),
        ]);
    }

    public function audit(CompanyContext $context): View
    {
        return view('platform.break-glass.audit', [
            'grant' => $context->grant(),
            'entries' => AuditLog::query()->where('company_id', $context->idOrFail())->with('actor')->latest('id')->simplePaginate(50),
        ]);
    }
}
