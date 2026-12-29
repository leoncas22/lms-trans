<?php

namespace App\Http\Controllers\Organization;

use App\Actions\Organization\ChangeCatalogStatus;
use App\Actions\Organization\SavePosition;
use App\Enums\CatalogStatus;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\SavePositionRequest;
use App\Models\Position;
use App\Queries\Organization\EmploymentOptions;
use App\Support\Search;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PositionController extends Controller
{
    public function __construct(private CompanyContext $context) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Position::class);
        $search = Search::text($request, 'q');
        $status = Search::option($request, 'status', CatalogStatus::class);

        return view('companies.positions.index', [
            'company' => $this->context->company(),
            'search' => $search,
            'status' => $status,
            'positions' => Position::query()
                ->with('department')
                ->withCount(['memberships' => fn (Builder $members) => $members->where('status', '!=', MembershipStatus::Ended)])
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereLike('name', Search::pattern($search))->orWhereLike('code', Search::pattern($search))))
                ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
                ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(EmploymentOptions $options): View
    {
        Gate::authorize('create', Position::class);

        return view('companies.positions.form', ['company' => $this->context->company(), 'position' => null, 'departments' => $options->departments()]);
    }

    public function store(SavePositionRequest $request, SavePosition $savePosition): RedirectResponse
    {
        $position = $savePosition->handle(new Position, $request->details(), $request->department(), $request->user());

        return $this->backToList(__('companies.positions.flash.created', ['name' => $position->name]));
    }

    public function edit(Position $position, EmploymentOptions $options): View
    {
        Gate::authorize('update', $position);

        return view('companies.positions.form', ['company' => $this->context->company(), 'position' => $position, 'departments' => $options->departments($position->department_id)]);
    }

    public function update(SavePositionRequest $request, Position $position, SavePosition $savePosition): RedirectResponse
    {
        $position = $savePosition->handle($position, $request->details(), $request->department(), $request->user());

        return $this->backToList(__('companies.positions.flash.updated', ['name' => $position->name]));
    }

    public function archive(Request $request, Position $position, ChangeCatalogStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('update', $position);
        $changeStatus->archive($position, $request->user());

        return $this->backToList(__('companies.positions.flash.archived', ['name' => $position->name]));
    }

    public function restore(Request $request, Position $position, ChangeCatalogStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('update', $position);
        $changeStatus->restore($position, $request->user());

        return $this->backToList(__('companies.positions.flash.restored', ['name' => $position->name]));
    }

    private function backToList(string $message): RedirectResponse
    {
        return redirect()->route('company.positions.index', $this->context->company())->with('status', $message);
    }
}
