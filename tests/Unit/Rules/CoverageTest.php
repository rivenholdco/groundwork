<?php

use App\Services\Rules\CosineSimilarity;
use App\Services\Rules\CoverageGate;

test('similarity depends on direction, not length', function (array $a, array $b, float $similarity) {
    expect((new CosineSimilarity)->between($a, $b))->toEqualWithDelta($similarity, 0.0001);
})->with([
    'same direction' => [[1.0, 2.0], [2.0, 4.0], 1.0],
    'unrelated' => [[1.0, 0.0], [0.0, 1.0], 0.0],
    'opposite' => [[1.0, 0.0], [-1.0, 0.0], -1.0],
    'empty vector' => [[0.0, 0.0], [1.0, 0.0], 0.0],
]);

test('only clearly unrelated questions are turned away without the AI', function () {
    $gate = new CoverageGate;

    expect($gate->mayBeCovered(0.58))->toBeFalse()->and($gate->mayBeCovered(0.69))->toBeTrue();
});
