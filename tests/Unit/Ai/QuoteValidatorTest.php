<?php

use App\Models\Chunk;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\Validators\QuoteValidator;

function find(string $quote, string $content): ?string
{
    return (new QuoteValidator)->findIn($quote, $content);
}

test('the material\'s own words come back, whatever the model changed around them', function (string $quote, string $content, string $expected) {
    expect(find($quote, $content))->toBe($expected);
})->with([
    'exact' => ['ATP stores energy', 'In cells, ATP stores energy. It is used fast.', 'ATP stores energy.'],
    'case and punctuation' => ['atp stores energy, for later!', 'ATP stores energy (for later).', 'ATP stores energy (for later).'],
    'line breaks' => ['plants turn light into sugar', "Plants turn\nlight   into sugar.", "Plants turn\nlight   into sugar."],
    'hyphen at a line end' => ['during photosynthesis plants', "During photo-\nsynthesis plants grow.", "During photo-\nsynthesis plants"],
    'PDF ligatures' => ['the first efficient engine', 'The ﬁrst eﬃcient engine ran.', 'The ﬁrst eﬃcient engine'],
    'signs that change the meaning' => ['5 degrees slows growth by 90', 'Below -5 degrees slows growth by 90%, they say.', '-5 degrees slows growth by 90%'],
    'accents and symbols before the quote' => ['énergie solaire utile', '→ “L’énergie solaire utile”', 'énergie solaire utile'],
]);

test('quotes that are not in the material are rejected', function (string $quote) {
    expect(find($quote, 'ATP stores energy for the cell. It lasts 10 seconds.'))->toBeNull();
})->with([
    'invented' => 'ADP destroys energy for the cell',
    'one changed word' => 'ATP wastes energy for the cell',
    'a changed number' => 'It lasts 90 seconds',
    'skips words' => 'ATP stores energy ... It lasts 10 seconds',
    'too short to prove anything' => 'the cell',
    'empty' => '',
]);

test('a quote under the wrong label still gets its real passage and page', function () {
    $chunks = new LabelledChunks(collect([
        (new Chunk)->forceFill(['id' => 'a', 'position' => 1, 'page' => 3, 'content' => 'Light hits the leaf.']),
        (new Chunk)->forceFill(['id' => 'b', 'position' => 2, 'page' => 4, 'content' => 'Water splits into oxygen.']),
    ]));
    $quote = (new QuoteValidator)->locate('water splits into oxygen', 'C1', $chunks);

    expect($quote?->toArray())->toBe(['quote' => 'Water splits into oxygen.', 'chunk_id' => 'b', 'page' => 4])
        ->and((new QuoteValidator)->locate('water turns into wine today', 'C1', $chunks))->toBeNull();
});
