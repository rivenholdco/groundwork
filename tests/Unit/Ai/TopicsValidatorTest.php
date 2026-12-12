<?php

use App\Exceptions\InvalidAiOutput;
use App\Models\Chunk;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\Validators\TopicsValidator;

beforeEach(function () {
    $this->chunks = new LabelledChunks(collect([1, 2])->map(
        fn (int $n) => (new Chunk)->forceFill(['id' => "uuid-{$n}", 'position' => $n, 'content' => 'text']),
    ));
    $this->validate = fn (array $topics) => app(TopicsValidator::class)->validate(['topics' => $topics], $this->chunks);
});

function topic(array $refs, array $override = []): array
{
    return [...['title' => 'ATP', 'summary' => 'How cells store energy.', 'chunk_refs' => $refs], ...$override];
}

test('labels are mapped back to real passages', function () {
    expect(($this->validate)([topic(['C1', 'C2', 'C1'])]))
        ->toBe([['title' => 'ATP', 'summary' => 'How cells store energy.', 'chunk_ids' => ['uuid-1', 'uuid-2']]]);
});

test('invented labels are dropped, and so are topics left without a passage', function () {
    $topics = ($this->validate)([topic(['C1', 'C99']), topic(['C42']), topic([])]);

    expect($topics)->toHaveCount(1)->and($topics[0]['chunk_ids'])->toBe(['uuid-1']);
});

test('answers that cannot be repaired are rejected', function (array $topics) {
    expect(fn () => ($this->validate)($topics))->toThrow(InvalidAiOutput::class);
})->with([
    'no topics' => [[]],
    'only invented labels' => [[topic(['C99'])]],
    'missing title' => [[['summary' => 'x', 'chunk_refs' => ['C1']]]],
    'title too long' => [[topic(['C1'], ['title' => str_repeat('a', 81)])]],
    'too many topics' => [array_fill(0, 13, topic(['C1']))],
]);
