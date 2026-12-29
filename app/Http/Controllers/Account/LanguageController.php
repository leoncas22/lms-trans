<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ChangeLanguageRequest;
use Illuminate\Http\RedirectResponse;

class LanguageController extends Controller
{
    public function __invoke(ChangeLanguageRequest $request): RedirectResponse
    {
        $locale = $request->validated('locale');

        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back(fallback: route('login'));
    }
}
