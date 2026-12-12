<?php

namespace App\Services\Rules;

use App\Models\Topic;
use Illuminate\Support\Collection;

class WeakTopicSelector
{
    /**
     * @param  Collection<int, Topic>  $topics
     * @return Collection<int, Topic> weakest first
     */
    public function weakest(Collection $topics): Collection
    {
        return $topics
            ->filter(fn (Topic $topic): bool => $topic->isWeak())
            ->sortBy(fn (Topic $topic): int => (int) $topic->mastery())
            ->values();
    }

    /**
     * The next topic to practise. With several weak topics, the same one never comes twice in a row.
     *
     * @param  Collection<int, Topic>  $topics
     */
    public function next(Collection $topics, ?string $previousTopicId): ?Topic
    {
        $weak = $this->weakest($topics);

        return $weak->first(fn (Topic $topic): bool => $topic->id !== $previousTopicId) ?? $weak->first();
    }
}
