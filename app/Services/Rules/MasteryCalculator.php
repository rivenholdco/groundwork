<?php

namespace App\Services\Rules;

/**
 * How well a learner knows a topic: the average of the last three scores, where newer answers count more.
 */
class MasteryCalculator
{
    /** Weight of the newest score, the one before it, and the one before that. */
    private const WEIGHTS = [3, 2, 1];

    /**
     * @param  list<int>  $scores  newest first
     * @return int|null 0 to 100, or null before the first answer
     */
    public function calculate(array $scores): ?int
    {
        $recent = array_slice($scores, 0, count(self::WEIGHTS));

        if ($recent === []) {
            return null;
        }

        $weights = array_slice(self::WEIGHTS, 0, count($recent));
        $total = array_sum(array_map(fn (int $score, int $weight): int => $score * $weight, $recent, $weights));

        return (int) round($total / array_sum($weights));
    }
}
