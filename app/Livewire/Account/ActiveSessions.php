<?php

namespace App\Livewire\Account;

use App\Actions\Account\RevokeSessions;
use App\Livewire\Concerns\RequiresRecentPassword;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ActiveSessions extends Component
{
    use RequiresRecentPassword;

    public bool $ended = false;

    public function revokeOthers(RevokeSessions $revoke): void
    {
        if (! $this->passwordWasConfirmedRecently()) {
            return;
        }

        $revoke->handle(Auth::user(), except: session()->getId());
        $this->ended = true;
    }

    public function render(): View
    {
        return view('livewire.account.active-sessions', ['sessions' => $this->sessions()]);
    }

    /**
     * @return Collection<int, array{ip: ?string, device: string, lastActive: string, isCurrent: bool}>
     */
    private function sessions(): Collection
    {
        return DB::table(config('session.table'))
            ->where('user_id', Auth::id())
            ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->unix())
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $session) => [
                'ip' => $session->ip_address,
                'device' => $this->device((string) $session->user_agent),
                'lastActive' => Date::createFromTimestamp($session->last_activity)->diffForHumans(),
                'isCurrent' => $session->id === session()->getId(),
            ]);
    }

    private function device(string $userAgent): string
    {
        $find = fn (array $names) => collect($names)->first(fn (string $name, string $needle) => str_contains($userAgent, $needle));

        return __('account.sessions.device', [
            'browser' => $find(['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari']) ?? __('account.sessions.unknown'),
            'system' => $find(['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Mac OS' => 'macOS', 'Linux' => 'Linux']) ?? __('account.sessions.unknown'),
        ]);
    }
}
