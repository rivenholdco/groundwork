<?php

namespace App\Services\Rules;

class CosineSimilarity
{
    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     * @return float 1 for the same direction, 0 for unrelated
     */
    public function between(array $a, array $b): float
    {
        $dot = $lengthA = $lengthB = 0.0;

        foreach ($a as $i => $value) {
            $dot += $value * $b[$i];
            $lengthA += $value ** 2;
            $lengthB += $b[$i] ** 2;
        }

        return $lengthA > 0 && $lengthB > 0 ? $dot / sqrt($lengthA * $lengthB) : 0.0;
    }
}
