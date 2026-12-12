<?php

namespace App\Services\Rules;

use Carbon\CarbonInterface;

/**
 * Spaced repetition: decides when a topic comes back, with longer gaps the better it is remembered.
 */
class ReviewScheduler
{
    /** Days until the next review, for each step. A finished topic has no next review. */
    private const DAYS = [1 => 1, 2 => 3, 3 => 7];

    private const FIRST_STEP_AFTER_PASSING = 2;

    private const LAST_STEP = 3;

    private const DONE = 4;

    private const PASSED_FROM = 60;

    private const REMEMBERED_FROM = 80;

    /**
     * A weak answer brings the topic back tomorrow. A good one only moves it on when its review is due:
     * answering well three times in five minutes does not show that it will be remembered next week.
     *
     * @return array{review_step: int, next_review_at: CarbonInterface|null}
     */
    public function after(int $step, ?CarbonInterface $dueAt, int $score, CarbonInterface $answeredAt): array
    {
        if ($score < self::PASSED_FROM) {
            return $this->plan(1, $answeredAt);
        }

        $isEarly = $dueAt !== null && $answeredAt->isBefore($dueAt);

        if ($step === self::DONE || $isEarly) {
            return ['review_step' => $step, 'next_review_at' => $dueAt];
        }

        if ($step === self::LAST_STEP) {
            return $this->plan($score >= self::REMEMBERED_FROM ? self::DONE : self::LAST_STEP, $answeredAt);
        }

        return $this->plan(max($step + 1, self::FIRST_STEP_AFTER_PASSING), $answeredAt);
    }

    /**
     * @return array{review_step: int, next_review_at: CarbonInterface|null}
     */
    private function plan(int $step, CarbonInterface $answeredAt): array
    {
        $days = self::DAYS[$step] ?? null;

        return ['review_step' => $step, 'next_review_at' => $days === null ? null : $answeredAt->copy()->addDays($days)];
    }
}
