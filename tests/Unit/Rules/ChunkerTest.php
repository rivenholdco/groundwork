<?php

use App\Services\Rules\Chunker;

function words(string $text): string
{
    return trim((string) preg_replace('/\s+/', ' ', $text));
}

test('short text stays in one passage', function () {
    expect((new Chunker)->chunkText("First paragraph.\n\nSecond paragraph."))
        ->toBe(["First paragraph.\n\nSecond paragraph."]);
});

test('empty text gives no passages', function () {
    expect((new Chunker)->chunkText("  \n\n "))->toBe([]);
});

test('long text is split at sentence ends without losing any words', function () {
    $text = trim(str_repeat('Plants turn light into chemical energy. ', 80));

    $chunks = (new Chunker)->chunkText($text);

    expect(count($chunks))->toBeGreaterThan(2)
        ->and(words(implode(' ', $chunks)))->toBe(words($text));
    foreach ($chunks as $chunk) {
        expect(mb_strlen($chunk))->toBeLessThanOrEqual(1200)
            ->and($chunk)->toEndWith('.');
    }
});

test('text without sentences is split between words', function () {
    $text = trim(str_repeat('mitochondria ', 200));

    $chunks = (new Chunker)->chunkText($text);

    expect(words(implode(' ', $chunks)))->toBe($text);
});

test('one very long word is still split', function () {
    expect((new Chunker)->chunkText(str_repeat('a', 2500)))->toHaveCount(3);
});

test('a short leftover joins the passage before it', function () {
    $chunks = (new Chunker)->chunkText(str_repeat('a', 990)."\n\nThe end.");

    expect($chunks)->toHaveCount(1)->and($chunks[0])->toEndWith('The end.');
});

test('passages never cross a page and keep its number', function () {
    $chunks = (new Chunker)->chunkPages([1 => 'Page one.', 2 => '', 3 => 'Page three.']);

    expect($chunks)->toBe([
        ['page' => 1, 'content' => 'Page one.'],
        ['page' => 3, 'content' => 'Page three.'],
    ]);
});
