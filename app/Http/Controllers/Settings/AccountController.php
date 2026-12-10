<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The signed-in user's own profile, password, language and two-factor settings.
 * Saving goes through Fortify's routes; this controller only renders the pages.
 */
class AccountController extends Controller
{
    public function profile(): Response
    {
        return Inertia::render('settings/profile');
    }

    public function security(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/security', [
            'twoFactor' => [
                'enabled' => $user->hasTwoFactorEnabled(),
                'pendingConfirmation' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
                'required' => $user->mustUseTwoFactor(),
            ],
        ]);
    }

    public function updateLocale(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(array_keys(config('kotakflash.locales')))],
        ]);

        $request->user()->forceFill(['locale' => $data['locale']])->save();

        return back();
    }
}
