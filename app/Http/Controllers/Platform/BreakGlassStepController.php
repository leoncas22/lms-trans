<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Platform\DecideBreakGlass;
use App\Actions\Platform\EndBreakGlass;
use App\Actions\Platform\ReviewBreakGlass;
use App\Actions\Platform\StartBreakGlass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\DecideBreakGlassRequest;
use App\Http\Requests\Platform\ReviewBreakGlassRequest;
use App\Http\Requests\Platform\StartBreakGlassRequest;
use App\Models\BreakGlassGrant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The steps in the life of a grant. Platform and company routes share them: the policy decides which side may
 * take a step, and the actions authorize again on the locked row.
 */
class BreakGlassStepController extends Controller
{
    public function decide(DecideBreakGlassRequest $request, BreakGlassGrant $grant, DecideBreakGlass $decide): RedirectResponse
    {
        $decide->handle($grant, $request->user(), $request->approves());

        return back()->with('status', __($request->approves() ? 'platform.break_glass.flash.approved' : 'platform.break_glass.flash.rejected'));
    }

    public function start(StartBreakGlassRequest $request, BreakGlassGrant $grant, StartBreakGlass $start): RedirectResponse
    {
        $start->handle($grant, $request->user());

        return redirect()->route('platform.break-glass.show', $grant)->with('status', __('platform.break_glass.flash.started'));
    }

    public function end(Request $request, BreakGlassGrant $grant, EndBreakGlass $end): RedirectResponse
    {
        $end->finish($grant, $request->user());

        return redirect()->route('platform.break-glass.show', $grant)->with('status', __('platform.break_glass.flash.ended'));
    }

    public function revoke(Request $request, BreakGlassGrant $grant, EndBreakGlass $end): RedirectResponse
    {
        $end->revoke($grant, $request->user());

        return back()->with('status', __('platform.break_glass.flash.revoked'));
    }

    public function review(ReviewBreakGlassRequest $request, BreakGlassGrant $grant, ReviewBreakGlass $review): RedirectResponse
    {
        $review->handle($grant, $request->user(), $request->validated('note'));

        return back()->with('status', __('platform.break_glass.flash.reviewed'));
    }
}
