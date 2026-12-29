<?php

namespace App\Http\Controllers\Platform;

use App\Enums\CompanyStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Queries\Organization\ActiveCompanyAdmins;
use Illuminate\Contracts\View\View;

class PlatformHomeController extends Controller
{
    public function __invoke(ActiveCompanyAdmins $activeAdmins): View
    {
        $activeCompanies = Company::query()->where('status', CompanyStatus::Active)->orderBy('name')->get(['id', 'public_id', 'name']);

        return view('platform.home', [
            'companies' => Company::query()->toBase()->selectRaw('status, COUNT(*) AS number')->groupBy('status')->pluck('number', 'status'),
            'activeAccounts' => User::query()->where('status', UserStatus::Active)->count(),
            'withoutAdmin' => $activeCompanies->whereNotIn('id', $activeAdmins->companiesWith($activeCompanies->modelKeys()))->values(),
        ]);
    }
}
