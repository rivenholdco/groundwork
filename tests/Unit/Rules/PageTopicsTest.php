<?php

use App\Models\Chunk;
use App\Services\Rules\PageTopics;
use Illuminate\Support\Collection;

function chunksOn(array $pages): Collection
{
    return collect($pages)->map(fn (?int $page, int $i) => (new Chunk)->forceFill([
        'id' => 'id-'.($i + 1), 'position' => $i + 1, 'page' => $page, 'content' => "Text\nnumber ".($i + 1),
    ]));
}

test('a short document gets one topic per page', function () {
    $topics = (new PageTopics)->group(chunksOn([1, 1, 2]));

    expect(array_column($topics, 'title'))->toBe(['Page 1', 'Page 2'])
        ->and($topics[0]['chunk_ids'])->toBe(['id-1', 'id-2'])
        ->and($topics[0]['summary'])->toBe('Text number 1');
});

test('a long document is grouped into at most eight page ranges that cover everything', function () {
    $topics = (new PageTopics)->group(chunksOn(range(1, 60)));

    expect(count($topics))->toBeLessThanOrEqual(8)
        ->and($topics[0]['title'])->toBe('Pages 1–8')
        ->and(array_merge(...array_column($topics, 'chunk_ids')))->toHaveCount(60);
});

test('pasted text is grouped into parts', function () {
    expect(array_column((new PageTopics)->group(chunksOn([null, null])), 'title'))->toBe(['Part 1', 'Part 2']);
});
