<?php

namespace App\Http\Controllers\Auth;

use App\Actions\StartGuestSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Try it now": an empty guest account in one click.
 */
class GuestSessionController extends Controller
{
    public function store(Request $request, StartGuestSession $startSession): RedirectResponse
    {
        $startSession->handle($request);

        return to_route('materials.index');
    }
}
