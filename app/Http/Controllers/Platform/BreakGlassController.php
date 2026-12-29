<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Platform\RecordExpiredBreakGlass;
use App\Actions\Platform\RequestBreakGlass;
use App\Enums\BreakGlassArea;
use App\Enums\BreakGlassCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\RequestBreakGlassRequest;
use App\Models\BreakGlassGrant;
use App\Models\Company;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class BreakGlassController extends Controller
{
    public function index(RecordExpiredBreakGlass $recordExpired): View
    {
        Gate::authorize('viewAny', BreakGlassGrant::class);
        $recordExpired->handle();

        return view('platform.break-glass.index', [
            'grants' => BreakGlassGrant::query()->with(['company', 'requester'])->latest('requested_at')->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', BreakGlassGrant::class);

        return view('platform.break-glass.create', [
            'companies' => Company::query()->orderBy('name')->get(['id', 'public_id', 'name']),
            'categories' => BreakGlassCategory::cases(),
            'areas' => BreakGlassArea::cases(),
        ]);
    }

    public function store(RequestBreakGlassRequest $request, RequestBreakGlass $requestBreakGlass): RedirectResponse
    {
        $grant = $requestBreakGlass->handle(
            requester: $request->user(),
            company: Company::query()->where('public_id', $request->validated('company'))->sole(),
            category: $request->enum('category', BreakGlassCategory::class),
            reason: $request->validated('reason'),
            reference: $request->validated('reference'),
            areas: array_map(BreakGlassArea::from(...), array_values($request->validated('areas'))),
            minutes: $request->integer('duration'),
            isEmergency: $request->boolean('emergency'),
        );

        return redirect()->route('platform.break-glass.show', $grant)
            ->with('status', __($grant->is_emergency ? 'platform.break_glass.flash.started' : 'platform.break_glass.flash.requested'));
    }

    public function show(BreakGlassGrant $grant): View
    {
        Gate::authorize('view', $grant);

        return view('platform.break-glass.show', ['grant' => $grant->load(['company', 'requester'])]);
    }
}
