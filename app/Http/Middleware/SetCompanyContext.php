<?php

namespace App\Http\Middleware;

use App\Actions\Organization\SelectCompany;
use App\Enums\AuditEvent;
use App\Models\CompanyMembership;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\ActiveCompanySession;
use App\Support\Tenancy\CompanyContext;
use App\Support\Tenancy\MembershipResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The company in the address is a claim. It must match a membership that is usable right now and the company
 * selected in the session. Runs before route model binding, and again for every Livewire update.
 */
final class SetCompanyContext
{
    public function __construct(
        private CompanyContext $context,
        private MembershipResolver $memberships,
        private ActiveCompanySession $activeCompany,
        private SelectCompany $selectCompany,
        private AuditLogger $audit,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->clear();

        $usable = $this->memberships->usable($request->user());
        $selected = $usable->firstWhere('id', $this->activeCompany->membershipId());
        $membership = $usable->first(fn (CompanyMembership $membership) => $membership->company->public_id === $request->route('company'));

        if ($selected === null) {
            $this->activeCompany->forget();
        }

        if ($membership === null) {
            $this->audit->record(AuditEvent::CompanyAccessRefused, $request->user());
            abort(404);
        }

        if ($selected === null && $usable->count() === 1) {
            $this->selectCompany->handle($membership);
        } elseif ($selected?->id !== $membership->id) {
            return $this->askBeforeSwitching($request, $selected, $membership);
        }

        $this->context->enter($membership);
        $request->route()->forgetParameter('company');

        if (SetLocale::chosen($request) === null) {
            app()->setLocale($membership->company->locale);
        }

        return $next($request);
    }

    private function askBeforeSwitching(Request $request, ?CompanyMembership $selected, CompanyMembership $membership): Response
    {
        abort_if($request->hasHeader('X-Livewire'), 409);

        return response()->view('companies.switch', [
            'current' => $selected?->company,
            'target' => $membership->company,
        ], 409);
    }
}
