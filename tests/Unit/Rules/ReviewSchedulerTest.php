<?php

use App\Services\Rules\ReviewScheduler;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->now = CarbonImmutable::parse('2026-12-12 09:00');
});

test('a due topic comes back after a gap that depends on the answer', function (int $step, int $score, int $nextStep, ?int $days) {
    $due = $step === 0 ? null : $this->now->subHour();

    expect((new ReviewScheduler)->after($step, $due, $score, $this->now))
        ->toEqual(['review_step' => $nextStep, 'next_review_at' => $days === null ? null : $this->now->addDays($days)]);
})->with([
    'first answer, weak' => [0, 59, 1, 1],
    'first answer, good' => [0, 60, 2, 3],
    'good after one day' => [1, 60, 2, 3],
    'good after three days' => [2, 60, 3, 7],
    'remembered after seven days' => [3, 80, 4, null],
    'almost remembered after seven days' => [3, 79, 3, 7],
    'forgotten after seven days' => [3, 10, 1, 1],
]);

test('a good answer before the review is due does not move it on', function () {
    $due = $this->now->addDay();

    expect((new ReviewScheduler)->after(1, $due, 100, $this->now))->toBe(['review_step' => 1, 'next_review_at' => $due]);
});

test('a weak answer always brings the topic back tomorrow', function (int $step, ?int $dueInDays) {
    $due = $dueInDays === null ? null : $this->now->addDays($dueInDays);

    expect((new ReviewScheduler)->after($step, $due, 0, $this->now))->toEqual(['review_step' => 1, 'next_review_at' => $this->now->addDay()]);
})->with(['early' => [3, 5], 'already done' => [4, null]]);

test('a finished topic stays finished while the answers are good', function () {
    expect((new ReviewScheduler)->after(4, null, 100, $this->now))->toBe(['review_step' => 4, 'next_review_at' => null]);
});
