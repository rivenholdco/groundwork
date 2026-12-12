<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Try it now": gives every visitor a private guest account in one click.
 */
class GuestSessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $guest = (new User)->forceFill([
            'name' => 'Guest',
            'is_guest' => true,
            'locale' => Locale::current(),
            'last_active_at' => now(),
        ]);
        $guest->save();

        Auth::login($guest, remember: true);
        $request->session()->regenerate();

        return to_route('materials.index');
    }
}
