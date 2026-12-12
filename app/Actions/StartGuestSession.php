<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Gives a visitor their own private guest account and signs them in.
 */
class StartGuestSession
{
    public function handle(Request $request): User
    {
        $guest = (new User)->forceFill([
            'name' => __('Guest'),
            'is_guest' => true,
            'locale' => Locale::current(),
            'last_active_at' => now(),
        ]);
        $guest->save();

        Auth::login($guest, remember: true);
        $request->session()->regenerate();

        return $guest;
    }
}
