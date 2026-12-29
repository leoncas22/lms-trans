<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Fortify loads the account of the second sign-in step directly, so an account locked in between is caught here. */
final class EnsureChallengedAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->session()->get('login.id');

        if ($id === null || Auth::guard('web')->getProvider()->retrieveById($id) === null) {
            $request->session()->forget(['login.id', 'login.remember']);

            return redirect()->route('login');
        }

        return $next($request);
    }
}
