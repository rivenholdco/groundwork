<?php

namespace App\Services\Rules;

use App\Enums\KeyPointStatus;

/**
 * Turns the marks into a score from 0 to 100. The AI never sees or sets this number.
 */
class ScoreCalculator
{
    /** An answer that contradicts the material can't score higher than this. */
    private const MAX_WITH_MISCONCEPTION = 75;

    /**
     * @param  list<KeyPointStatus>  $statuses  one per key point
     */
    public function calculate(array $statuses, bool $hasMisconception = false): int
    {
        if ($statuses === []) {
            return 0;
        }

        $points = array_sum(array_map(fn (KeyPointStatus $status): float => match ($status) {
            KeyPointStatus::Covered => 1.0,
            KeyPointStatus::Partial => 0.5,
            KeyPointStatus::Missing => 0.0,
        }, $statuses));

        $score = (int) round($points / count($statuses) * 100);

        return $hasMisconception ? min($score, self::MAX_WITH_MISCONCEPTION) : $score;
    }
}
