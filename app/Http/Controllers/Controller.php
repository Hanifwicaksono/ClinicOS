<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Return an owner who came from the onboarding wizard to its hub; everyone else goes to the given index route.
     */
    protected function redirectToIndexOrSetup(Request $request, string $indexRoute): RedirectResponse
    {
        return redirect()->route(
            $request->boolean('from_setup') && $request->user()->isClinicOwner() ? 'onboarding.setup' : $indexRoute,
        );
    }
}
