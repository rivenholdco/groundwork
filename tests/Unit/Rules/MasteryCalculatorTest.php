<?php

use App\Services\Rules\MasteryCalculator;

test('mastery weighs the last three scores 3, 2 and 1, newest first', function (array $scores, ?int $mastery) {
    expect((new MasteryCalculator)->calculate($scores))->toBe($mastery);
})->with([
    'no answers yet' => [[], null],
    'one answer' => [[40], 40],
    'two answers' => [[100, 0], 60],
    'three answers' => [[100, 50, 0], 67],
    'older answers no longer count' => [[100, 100, 100, 0, 0], 100],
]);
