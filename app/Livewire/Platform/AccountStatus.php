<?php

namespace App\Livewire\Platform;

use App\Actions\Platform\AffectedCompaniesChanged;
use App\Actions\Platform\ChangeAccountStatus;
use App\Enums\AuditEvent;
use App\Enums\LockType;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Queries\Organization\ActiveCompanyAdmins;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Finds one account by its exact address. There is no list, because super admins do not browse people.
 *
 * Locking takes two steps: the reason with the affected companies, and a final confirmation. The browser cannot
 * change the step or the list, because both are locked properties.
 */
class AccountStatus extends Component
{
    public string $email = '';

    #[Locked]
    public ?string $accountId = null;

    public string $message = '';

    /** Null, 'reason' or 'confirm'. */
    #[Locked]
    public ?string $step = null;

    /** @var list<string> the public identifiers of the companies on the screen */
    #[Locked]
    public array $affected = [];

    #[Locked]
    public bool $listChanged = false;

    /** The super admin's own choice, without a default. A lock that affects a company is a security lock anyway. */
    public string $type = '';

    public string $reason = '';

    public bool $acknowledged = false;

    public function boot(): void
    {
        Gate::authorize('operate-platform');
    }

    public function find(): void
    {
        $this->reset('accountId', 'message', 'type', 'reason');
        $this->cancel();
        $validated = $this->validate(['email' => ['required', 'string', 'email']]);

        $this->accountId = User::query()->where('email', Str::lower($validated['email']))->value('public_id');

        if ($this->accountId === null) {
            $this->addError('email', __('platform.accounts.not_found'));
        }
    }

    /** The first step, with a fresh list of companies. */
    public function review(ActiveCompanyAdmins $activeAdmins): void
    {
        $account = $this->account();
        Gate::authorize('lock', $account);

        $this->cancel();
        $this->message = '';
        $this->step = 'reason';
        $this->affected = $activeAdmins->soleMembershipsOf($account)
            ->map(fn (CompanyMembership $membership) => $membership->company->public_id)->all();
    }

    /** The final confirmation is for the type on the screen. Another one starts again at the first step. */
    public function updatedType(): void
    {
        if ($this->step === 'confirm') {
            $this->step = 'reason';
        }
    }

    public function proceed(): void
    {
        Gate::authorize('lock', $this->account());

        if ($this->step === 'reason') {
            $this->validateDecision();
            $this->step = 'confirm';
        }
    }

    public function cancel(): void
    {
        $this->reset('step', 'affected', 'listChanged', 'acknowledged');
        $this->resetErrorBag();
    }

    public function lock(ChangeAccountStatus $change, ActiveCompanyAdmins $activeAdmins): void
    {
        $account = $this->account();
        Gate::authorize('lock', $account);

        if ($this->step !== 'confirm') {
            return;
        }

        // A refused value belongs to the first step, so that is where its message appears.
        $this->step = 'reason';
        $this->validateDecision();

        try {
            $change->lock($account, Auth::user(), $this->lockType(), $this->reason, $this->affected);
        } catch (AffectedCompaniesChanged) {
            $this->review($activeAdmins);
            $this->listChanged = true;

            return;
        }

        $this->cancel();
        $this->reset('type', 'reason');
        $this->message = __('platform.accounts.locked');
    }

    public function unlock(ChangeAccountStatus $change): void
    {
        $change->unlock($this->account(), Auth::user());
        $this->message = $this->account()->canSignIn() ? __('platform.accounts.unlocked') : __('platform.accounts.unlocked_reset');
    }

    public function render(ActiveCompanyAdmins $activeAdmins): View
    {
        $account = $this->accountId === null ? null : $this->account();
        $lastLock = $account === null || $account->isActive() ? null : $this->lastLockOf($account);
        $companies = Company::query()
            ->whereIn('public_id', $lastLock === null ? $this->affected : array_column($lastLock->changes['companies'] ?? [], 'id'))
            ->orderBy('name')->orderBy('id')->get();

        return view('livewire.platform.account-status', [
            'account' => $account,
            'lastLock' => $lastLock,
            'lockType' => $this->lockType(),
            'companies' => $companies,
            'administered' => $lastLock === null ? [] : $activeAdmins->companiesWith($companies->modelKeys()),
        ]);
    }

    private function lockType(): ?LockType
    {
        return $this->affected === [] ? LockType::tryFrom($this->type) : LockType::Security;
    }

    private function validateDecision(): void
    {
        $this->reason = trim($this->reason);
        $this->validate([
            'type' => [Rule::requiredIf($this->affected === []), 'nullable', Rule::enum(LockType::class)],
            'reason' => ['required', 'string', 'min:'.ChangeAccountStatus::MIN_REASON, 'max:'.ChangeAccountStatus::MAX_REASON],
            'acknowledged' => ['accepted'],
        ], ['acknowledged.accepted' => __('platform.accounts.acknowledge_required')], ['type' => __('platform.accounts.type'), 'reason' => __('platform.accounts.reason')]);
    }

    private function lastLockOf(User $account): ?AuditLog
    {
        return AuditLog::query()->where('event', AuditEvent::AccountLocked)
            ->where('subject_type', $account->getMorphClass())->where('subject_id', $account->id)
            ->with('actor')->latest('id')->first();
    }

    private function account(): User
    {
        return User::query()->where('public_id', $this->accountId)->firstOrFail();
    }
}
