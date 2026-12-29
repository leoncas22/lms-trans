<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Queries\Organization\CompanyAuditEntries;
use App\Support\Search;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CompanyAuditController extends Controller
{
    public function __invoke(Request $request, CompanyContext $context, CompanyAuditEntries $entries): View
    {
        Gate::authorize('viewAny', AuditLog::class);
        $timezone = $context->company()->timezone;
        $filters = array_map(fn (string $key) => Search::text($request, $key), array_combine(CompanyAuditEntries::FILTERS, CompanyAuditEntries::FILTERS));
        $page = $entries->filtered(
            search: $filters['q'],
            event: $filters['event'],
            actor: $filters['actor'],
            from: Search::day($request, 'from', $timezone),
            to: Search::day($request, 'to', $timezone),
        )->paginate(25)->withQueryString();

        return view('companies.audit', [
            'company' => $context->company(),
            'filters' => $filters,
            'isFiltered' => array_filter($filters) !== [],
            'entries' => $page,
            'events' => $entries->events(),
            'actors' => $entries->actors(),
            'colleagues' => $entries->colleaguesAmong($page->getCollection()),
        ]);
    }
}
