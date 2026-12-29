<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class RecoveryCodeChallengeController extends Controller
{
    public function __invoke(): View
    {
        return view('auth.recovery-challenge');
    }
}
