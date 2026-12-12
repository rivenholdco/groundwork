<?php

namespace App\Services\Rules;

/**
 * Moves a topic's questions one level up after a strong answer, and one level down after a weak one.
 */
class DifficultyAdjuster
{
    private const MIN = 1;

    private const MAX = 3;

    private const HARDER_FROM = 80;

    private const EASIER_BELOW = 50;

    public function after(int $difficulty, int $score): int
    {
        return match (true) {
            $score >= self::HARDER_FROM => min($difficulty + 1, self::MAX),
            $score < self::EASIER_BELOW => max($difficulty - 1, self::MIN),
            default => $difficulty,
        };
    }
}
