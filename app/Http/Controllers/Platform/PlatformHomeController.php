<?php

namespace App\Http\Controllers\Platform;

use App\Enums\CompanyStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Contracts\View\View;

class PlatformHomeController extends Controller
{
    public function __invoke(): View
    {
        return view('platform.home', [
            'activeCompanies' => Company::query()->where('status', CompanyStatus::Active)->count(),
            'activeAccounts' => User::query()->where('status', UserStatus::Active)->count(),
        ]);
    }
}
