<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers when a guest was last here, so only guests who stopped coming are deleted.
 */
class RecordGuestActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Once an hour is precise enough, and saves a write on every request.
        if ($user?->is_guest && ! $user->last_active_at?->isAfter(now()->subHour())) {
            $user->forceFill(['last_active_at' => now()])->save();
        }

        return $next($request);
    }
}
