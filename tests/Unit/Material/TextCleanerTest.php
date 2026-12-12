<?php

use App\Services\Material\TextCleaner;

test('it tidies whitespace but keeps paragraphs', function () {
    expect((new TextCleaner)->clean("  One\t two \r\n three\r\n\r\n\r\n\r\nFour  "))
        ->toBe("One two\nthree\n\nFour");
});

test('it removes characters the database rejects or the learner cannot see', function () {
    expect((new TextCleaner)->clean("photo\u{AD}syn\0thesis\u{200B}"))->toBe('photosynthesis');
});

test('it repairs invalid UTF-8', function () {
    expect(mb_check_encoding((new TextCleaner)->clean("caf\xE9 au lait"), 'UTF-8'))->toBeTrue();
});

test('it keeps non-English text intact', function () {
    expect((new TextCleaner)->clean('Énergie, क्षेत्र, 光合作用'))->toBe('Énergie, क्षेत्र, 光合作用');
});
