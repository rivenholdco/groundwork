<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Open the demo": signs the visitor in to the shared, seeded demo account.
 */
class DemoSessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Auth::login(User::query()->where('is_demo', true)->firstOrFail());
        $request->session()->regenerate();

        return to_route('materials.index');
    }
}
