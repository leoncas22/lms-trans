<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Date;

/** The page asks for the password, but an open page can be older than that. Each sensitive action checks again. */
trait RequiresRecentPassword
{
    private function passwordWasConfirmedRecently(): bool
    {
        $age = Date::now()->unix() - (int) session('auth.password_confirmed_at', 0);

        if ($age < config('auth.password_timeout')) {
            return true;
        }

        redirect()->setIntendedUrl(route('account.security'));
        $this->redirectRoute('password.confirm');

        return false;
    }
}
