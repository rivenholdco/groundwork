<?php

namespace App\Http\Controllers\Auth;

use App\Actions\CreateDemoMaterial;
use App\Actions\StartGuestSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Open the demo": a guest account that already has the sample document, with some answers.
 */
class DemoSessionController extends Controller
{
    public function store(Request $request, StartGuestSession $startSession, CreateDemoMaterial $createDemo): RedirectResponse
    {
        return to_route('materials.show', $createDemo->handle($startSession->handle($request)));
    }
}
