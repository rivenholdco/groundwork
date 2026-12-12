<?php

namespace App\Actions;

use App\Models\Topic;
use App\Services\Rules\DifficultyAdjuster;
use App\Services\Rules\ReviewScheduler;
use Carbon\CarbonInterface;

/**
 * After an answer, decides when its topic comes back and how hard the next question is.
 */
class PlanNextPractice
{
    public function __construct(
        private readonly DifficultyAdjuster $difficulty,
        private readonly ReviewScheduler $reviews,
    ) {}

    public function handle(Topic $topic, int $score, CarbonInterface $answeredAt): void
    {
        $topic->update([
            'difficulty' => $this->difficulty->after($topic->difficulty, $score),
            ...$this->reviews->after($topic->review_step, $topic->next_review_at, $score, $answeredAt),
        ]);
    }
}
