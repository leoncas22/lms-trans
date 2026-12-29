<?php

namespace App\Livewire\Organization;

use App\Actions\Organization\ReactivateMembership;
use App\Actions\Organization\SuspendMembership;
use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Queries\Organization\EmploymentOptions;
use App\Support\Search;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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

    private const FILTERS = ['search', 'department', 'position', 'account', 'status'];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $department = '';

    #[Url(except: '')]
    public string $position = '';

    #[Url(except: '')]
    public string $account = '';

    #[Url(except: '')]
    public string $status = '';

    public string $message = '';

    /** Runs on every request to the component, not only when the page opens. */
    public function boot(): void
    {
        Gate::authorize('viewAny', CompanyMembership::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTERS, true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(self::FILTERS);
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

    public function render(CompanyContext $context, EmploymentOptions $options): View
    {
        return view('livewire.organization.member-directory', [
            'company' => $context->company(),
            'departments' => $options->departments(),
            'positions' => $options->positions(),
            'isFiltered' => $this->only(self::FILTERS) !== array_fill_keys(self::FILTERS, ''),
            'members' => $this->members(),
        ]);
    }

    private function members(): LengthAwarePaginator
    {
        $pattern = Search::pattern(trim($this->search));

        return CompanyMembership::query()
            ->with(['user', 'roles', 'department', 'position'])
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('display_name', $pattern)
                ->orWhereLike('employee_number', $pattern)
                ->orWhereHas('user', fn (Builder $user) => $user->whereLike('name', $pattern)->orWhereLike('email', $pattern))))
            ->when($this->department !== '', fn (Builder $query) => $query->whereHas('department', fn (Builder $department) => $department->where('public_id', $this->department)))
            ->when($this->position !== '', fn (Builder $query) => $query->whereHas('position', fn (Builder $position) => $position->where('public_id', $this->position)))
            ->when(UserStatus::tryFrom($this->account), fn (Builder $query, UserStatus $status) => $query->whereHas('user', fn (Builder $user) => $user->where('status', $status)))
            ->when(MembershipStatus::tryFrom($this->status), fn (Builder $query, MembershipStatus $status) => $query->where('status', $status))
            ->orderBy(User::query()->select('name')->whereColumn('users.id', 'company_memberships.user_id'))
            ->orderBy('id')
            ->paginate(20);
    }

    /** The company scope applies, so a member of another company is not found. */
    private function member(string $publicId): CompanyMembership
    {
        return CompanyMembership::query()->with(['user', 'roles'])->where('public_id', $publicId)->firstOrFail();
    }
}
