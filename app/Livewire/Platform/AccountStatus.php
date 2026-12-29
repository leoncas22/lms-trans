<?php

namespace App\Livewire\Platform;

use App\Actions\Platform\ChangeAccountStatus;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Finds one account by its exact address. There is no list, because super admins do not browse people. */
class AccountStatus extends Component
{
    public string $email = '';

    #[Locked]
    public ?string $accountId = null;

    public string $message = '';

    public function boot(): void
    {
        Gate::authorize('operate-platform');
    }

    public function find(): void
    {
        $this->reset('accountId', 'message');
        $validated = $this->validate(['email' => ['required', 'string', 'email']]);

        $this->accountId = User::query()->where('email', Str::lower($validated['email']))->value('public_id');

        if ($this->accountId === null) {
            $this->addError('email', __('platform.accounts.not_found'));
        }
    }

    public function lock(ChangeAccountStatus $change): void
    {
        $change->lock($this->account(), Auth::user());
        $this->message = __('platform.accounts.locked');
    }

    public function unlock(ChangeAccountStatus $change): void
    {
        $change->unlock($this->account(), Auth::user());
        $this->message = __('platform.accounts.unlocked');
    }

    public function render(): View
    {
        return view('livewire.platform.account-status', ['account' => $this->accountId === null ? null : $this->account()]);
    }

    private function account(): User
    {
        return User::query()->where('public_id', $this->accountId)->firstOrFail();
    }
}
