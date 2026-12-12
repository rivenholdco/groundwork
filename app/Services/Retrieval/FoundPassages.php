<?php

namespace App\Services\Retrieval;

use App\Models\Chunk;
use Illuminate\Support\Collection;

readonly class FoundPassages
{
    /**
     * @param  Collection<int, Chunk>  $chunks  best match first
     * @param  bool  $mayBeCovered  false when even the best match is clearly about something else
     */
    public function __construct(public Collection $chunks, public bool $mayBeCovered) {}
}
