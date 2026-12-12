<?php

use App\Models\Chunk;
use App\Services\Ai\LabelledChunks;

beforeEach(function () {
    $this->labelled = new LabelledChunks(collect([
        new Chunk(['position' => 1, 'page' => 3, 'content' => str_repeat('a', 100)]),
        new Chunk(['position' => 2, 'page' => null, 'content' => str_repeat('b', 100)]),
    ]));
});

test('passages are labelled by position, with their page', function () {
    expect($this->labelled->toPrompt())
        ->toBe('C1 [page 3]: '.str_repeat('a', 100)."\n\nC2 [no page]: ".str_repeat('b', 100));
});

test('a character budget is shared equally', function () {
    expect($this->labelled->toPrompt(20))->toBe("C1 [page 3]: aaaaaaaaaa\n\nC2 [no page]: bbbbbbbbbb");
});

test('an invented label finds nothing', function () {
    expect($this->labelled->find('C2')?->position)->toBe(2)
        ->and($this->labelled->find('C9'))->toBeNull();
});
