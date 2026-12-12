<?php

namespace App\Services;

use App\Exceptions\UsageLimitReached;
use App\Models\User;
use Illuminate\Cache\RateLimiter;

/**
 * Keeps one learner from using up the free AI quota that all learners share.
 */
class UsageLimiter
{
    private const MINUTE = 60;

    private const DAY = 86_400;

    public function __construct(private readonly RateLimiter $limiter) {}

    /**
     * Call before anything that may ask the AI.
     *
     * @throws UsageLimitReached
     */
    public function aiAction(User $user): void
    {
        $this->count("ai-minute:{$user->id}", config()->integer('groundwork.ai_actions_per_minute'), self::MINUTE, fn (int $seconds): string => trans_choice(
            'That was fast! Please wait :count second and try again.|That was fast! Please wait :count seconds and try again.', $seconds,
        ));

        $this->count("ai-day:{$user->id}", config()->integer('groundwork.ai_actions_per_day'), self::DAY, fn (): string => __('You have reached today\'s limit for the AI. Please come back tomorrow.'));
    }

    /**
     * @throws UsageLimitReached
     */
    public function upload(User $user): void
    {
        $this->count("uploads:{$user->id}", config()->integer('groundwork.uploads_per_day'), self::DAY, fn (): string => __('You have reached today\'s limit for new materials. Please come back tomorrow.'));
    }

    /**
     * @param  callable(int): string  $message  gets the seconds left to wait
     *
     * @throws UsageLimitReached
     */
    private function count(string $key, int $max, int $seconds, callable $message): void
    {
        if ($this->limiter->tooManyAttempts($key, $max)) {
            throw new UsageLimitReached($message($this->limiter->availableIn($key)));
        }

        $this->limiter->hit($key, $seconds);
    }
}
