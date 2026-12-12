<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Cache;

/**
 * Deletes guests who stopped coming, together with everything they added.
 *
 * Free hosting has no scheduled jobs, but the uptime monitor opens the health page every few minutes.
 * So the first health check of each day does the cleaning, after its response is sent.
 */
class DeleteInactiveGuests
{
    public function handle(DiagnosingHealth $event): void
    {
        defer(function (): void {
            if (Cache::add('inactive-guests-deleted', true, now()->addDay())) {
                User::query()
                    ->where('is_guest', true)
                    ->where('last_active_at', '<', now()->subDays(config()->integer('groundwork.guest_retention_days')))
                    ->delete();
            }
        });
    }
}
