<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * The demo account is shared, so there the choice only lives in the visitor's own session.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate(['locale' => ['required', Rule::enum(Locale::class)]]);

        $locale = Locale::from($request->string('locale')->toString());
        $request->session()->put('locale', $locale->value);

        if ($request->user()?->is_demo === false) {
            $request->user()->update(['locale' => $locale]);
        }

        return back();
    }
}
