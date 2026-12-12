<?php

use App\Exceptions\InvalidAiOutput;
use App\Models\Chunk;
use App\Models\Question;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\Validators\MarksValidator;

beforeEach(function () {
    $chunks = new LabelledChunks(collect([
        (new Chunk)->forceFill(['id' => 'a', 'position' => 1, 'page' => 3, 'content' => 'Water splits into oxygen in the light.']),
    ]));
    $question = (new Question)->forceFill(['key_points' => [['id' => 'K1'], ['id' => 'K2']]]);
    $this->validate = fn (array $marks, array $misconceptions = []) => app(MarksValidator::class)->validate(
        ['marks' => $marks, 'misconceptions' => $misconceptions, 'feedback' => 'Good start.'], $question, $chunks,
    );
});

function givenMark(string $keyPoint, string $status = 'covered'): array
{
    return ['key_point' => $keyPoint, 'status' => $status, 'comment' => 'Yes.'];
}

test('marks follow the question\'s key points, and marks for invented ones are ignored', function () {
    $marks = ($this->validate)([givenMark('K9'), givenMark('K2', 'missing'), givenMark('K1')])['marks'];

    expect(array_column($marks, 'status', 'key_point_id'))->toBe(['K1' => 'covered', 'K2' => 'missing']);
});

test('incomplete or unknown marks are rejected', function (array $marks) {
    expect(fn () => ($this->validate)($marks))->toThrow(InvalidAiOutput::class);
})->with([
    'a key point is not marked' => [[givenMark('K1')]],
    'unknown status' => [[givenMark('K1', 'perfect'), givenMark('K2')]],
]);

test('a learner is only told they are wrong when the material proves it', function () {
    $claim = ['claim' => 'x', 'correction' => 'y', 'chunk_ref' => 'C1'];
    $misconceptions = ($this->validate)([givenMark('K1'), givenMark('K2')], [
        [...$claim, 'quote' => 'Everybody knows oxygen comes from air'],
        [...$claim, 'quote' => 'water splits into oxygen'],
    ])['misconceptions'];

    expect($misconceptions)->toBe([
        ['claim' => 'x', 'correction' => 'y', 'quote' => 'Water splits into oxygen', 'chunk_id' => 'a', 'page' => 3],
    ]);
});
