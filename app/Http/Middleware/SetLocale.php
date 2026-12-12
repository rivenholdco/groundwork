<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language: the visitor's own choice, then their account's, then their browser's.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $locale = Locale::tryFrom((string) $request->session()->get('locale'))
            ?? ($user?->is_demo ? null : $user?->locale)
            ?? Locale::from((string) $request->getPreferredLanguage(array_column(Locale::cases(), 'value')));

        app()->setLocale($locale->value);

        return $next($request);
    }
}
