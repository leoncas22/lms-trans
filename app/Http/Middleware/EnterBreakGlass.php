<?php

namespace App\Http\Middleware;

use App\Actions\Platform\RecordExpiredBreakGlass;
use App\Enums\AuditEvent;
use App\Enums\BreakGlassArea;
use App\Enums\BreakGlassState;
use App\Models\BreakGlassGrant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens one area of one company for reading. Only for GET routes with plain Blade pages. The view is recorded
 * first: if that fails, the page is not shown.
 */
final class EnterBreakGlass
{
    public function __construct(
        private CompanyContext $context,
        private AuditLogger $audit,
        private RecordExpiredBreakGlass $recordExpired,
    ) {}

    public function handle(Request $request, Closure $next, string $area): Response
    {
        $this->context->clear();

        $grant = BreakGlassGrant::query()
            ->where('public_id', $request->route('grant'))
            ->where('requested_by', $request->user()->id)
            ->firstOrFail();
        $area = BreakGlassArea::from($area);

        if ($grant->state() !== BreakGlassState::Active || ! $grant->allows($area)) {
            $this->audit->record(AuditEvent::BreakGlassRefused, $request->user(), subject: $grant, changes: ['area' => $area->value], grant: $grant);
            $this->recordExpired->handle();
            abort(403, __('platform.break_glass.refused'));
        }

        $this->audit->record(AuditEvent::BreakGlassViewed, $request->user(), subject: $grant, changes: ['area' => $area->value], grant: $grant);
        $this->context->enterReadOnly($grant->company, $grant);
        $request->route()->forgetParameter('grant');

        return $next($request);
    }
}
