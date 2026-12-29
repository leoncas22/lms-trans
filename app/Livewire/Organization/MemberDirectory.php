<?php

namespace App\Livewire\Organization;

use App\Actions\Organization\ReactivateMembership;
use App\Actions\Organization\SuspendMembership;
use App\Models\CompanyMembership;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class MemberDirectory extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public string $message = '';

    /** Runs on every request to the component, not only when the page opens. */
    public function boot(): void
    {
        Gate::authorize('viewAny', CompanyMembership::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function suspend(string $member, SuspendMembership $suspend): void
    {
        $membership = $this->member($member);
        Gate::authorize('suspend', $membership);
        $this->resetErrorBag();

        $suspend->handle($membership, Auth::user());
        $this->message = __('companies.members.suspended', ['name' => $membership->name()]);
    }

    public function reactivate(string $member, ReactivateMembership $reactivate): void
    {
        $membership = $this->member($member);
        Gate::authorize('reactivate', $membership);
        $this->resetErrorBag();

        $reactivate->handle($membership, Auth::user());
        $this->message = __('companies.members.reactivated', ['name' => $membership->name()]);
    }

    public function render(CompanyContext $context): View
    {
        $pattern = '%'.addcslashes(trim($this->search), '\\%_').'%';

        return view('livewire.organization.member-directory', [
            'company' => $context->company(),
            'members' => CompanyMembership::query()
                ->with(['user', 'roles'])
                ->when(trim($this->search) !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereLike('display_name', $pattern)
                    ->orWhereLike('employee_number', $pattern)
                    ->orWhereHas('user', fn (Builder $user) => $user->whereLike('name', $pattern)->orWhereLike('email', $pattern))))
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    /** The company scope applies, so a member of another company is not found. */
    private function member(string $publicId): CompanyMembership
    {
        return CompanyMembership::query()->with('user')->where('public_id', $publicId)->firstOrFail();
    }
}
