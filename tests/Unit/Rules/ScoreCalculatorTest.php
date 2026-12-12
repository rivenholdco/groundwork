<?php

use App\Enums\KeyPointStatus;
use App\Services\Rules\ScoreCalculator;

test('the score is the share of key points covered, with half for partial ones', function (array $statuses, int $score) {
    expect((new ScoreCalculator)->calculate(array_map(KeyPointStatus::from(...), $statuses)))->toBe($score);
})->with([
    'all covered' => [['covered', 'covered'], 100],
    'all missing' => [['missing', 'missing', 'missing'], 0],
    'one of three' => [['covered', 'missing', 'missing'], 33],
    'partial counts half' => [['covered', 'partial'], 75],
    'no key points' => [[], 0],
]);

test('contradicting the material caps the score at 75', function () {
    $score = new ScoreCalculator;

    expect($score->calculate([KeyPointStatus::Covered], hasMisconception: true))->toBe(75)
        ->and($score->calculate([KeyPointStatus::Missing], hasMisconception: true))->toBe(0);
});
