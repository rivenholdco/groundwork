<?php

namespace App\Services\Ai;

/**
 * A validated answer, and the logged run it came from.
 *
 * @template TOutput
 */
readonly class AiResult
{
    /**
     * @param  TOutput  $output
     */
    public function __construct(public mixed $output, public string $runId) {}
}
