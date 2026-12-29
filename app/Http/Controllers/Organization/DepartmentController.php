<?php

namespace App\Http\Controllers\Organization;

use App\Actions\Organization\ChangeCatalogStatus;
use App\Actions\Organization\SaveDepartment;
use App\Enums\CatalogStatus;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\SaveDepartmentRequest;
use App\Models\Department;
use App\Support\Search;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DepartmentController extends Controller
{
    public function __construct(private CompanyContext $context) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Department::class);
        $search = Search::text($request, 'q');
        $status = Search::option($request, 'status', CatalogStatus::class);

        return view('companies.departments.index', [
            'company' => $this->context->company(),
            'search' => $search,
            'status' => $status,
            'departments' => Department::query()
                ->withCount(['memberships' => fn (Builder $members) => $members->where('status', '!=', MembershipStatus::Ended)])
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereLike('name', Search::pattern($search))->orWhereLike('code', Search::pattern($search))))
                ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
                ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Department::class);

        return view('companies.departments.form', ['company' => $this->context->company(), 'department' => null]);
    }

    public function store(SaveDepartmentRequest $request, SaveDepartment $saveDepartment): RedirectResponse
    {
        $department = $saveDepartment->handle(new Department, $request->details(), $request->user());

        return $this->backToList(__('companies.departments.flash.created', ['name' => $department->name]));
    }

    public function edit(Department $department): View
    {
        Gate::authorize('update', $department);

        return view('companies.departments.form', ['company' => $this->context->company(), 'department' => $department]);
    }

    public function update(SaveDepartmentRequest $request, Department $department, SaveDepartment $saveDepartment): RedirectResponse
    {
        $department = $saveDepartment->handle($department, $request->details(), $request->user());

        return $this->backToList(__('companies.departments.flash.updated', ['name' => $department->name]));
    }

    public function archive(Request $request, Department $department, ChangeCatalogStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('update', $department);
        $changeStatus->archive($department, $request->user());

        return $this->backToList(__('companies.departments.flash.archived', ['name' => $department->name]));
    }

    public function restore(Request $request, Department $department, ChangeCatalogStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('update', $department);
        $changeStatus->restore($department, $request->user());

        return $this->backToList(__('companies.departments.flash.restored', ['name' => $department->name]));
    }

    private function backToList(string $message): RedirectResponse
    {
        return redirect()->route('company.departments.index', $this->context->company())->with('status', $message);
    }
}
