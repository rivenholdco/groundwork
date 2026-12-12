<?php

use App\Services\Rules\DifficultyAdjuster;

test('questions get harder after strong answers and easier after weak ones', function (int $difficulty, int $score, int $expected) {
    expect((new DifficultyAdjuster)->after($difficulty, $score))->toBe($expected);
})->with([
    'strong' => [2, 80, 3],
    'fine' => [2, 79, 2],
    'just enough' => [2, 50, 2],
    'weak' => [2, 49, 1],
    'never above 3' => [3, 100, 3],
    'never below 1' => [1, 0, 1],
]);
