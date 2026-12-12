<?php

namespace App\Services\Rules;

/**
 * Decides, without any AI, that a question is clearly not about the material.
 */
class CoverageGate
{
    /**
     * Measured on a real paper with gemini-embedding-2: unrelated questions reached 0.58 at most, and
     * questions it answers at least 0.69, also when asked in another language. In between, the AI decides.
     */
    private const MIN_SIMILARITY = 0.60;

    public function mayBeCovered(float $bestSimilarity): bool
    {
        return $bestSimilarity >= self::MIN_SIMILARITY;
    }
}
