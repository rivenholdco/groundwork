<?php

use App\Services\Ai\PromptLoader;

test('it fills the placeholders of a versioned prompt', function () {
    $prompt = (new PromptLoader)->load('find_topics', 'v1', ['language' => 'Bahasa Indonesia', 'passages' => 'C1 [page 1]: ATP']);

    expect($prompt->name)->toBe('find_topics')
        ->and($prompt->version)->toBe('v1')
        ->and($prompt->text)->toContain('in Bahasa Indonesia', 'C1 [page 1]: ATP')
        ->and($prompt->text)->not->toContain('{{');
});

test('a missing value is an error, never a silent blank', function () {
    (new PromptLoader)->load('find_topics', 'v1', ['language' => 'English']);
})->throws(InvalidArgumentException::class, 'passages');

test('placeholders inside the learner\'s own text are left alone', function () {
    $prompt = (new PromptLoader)->load('find_topics', 'v1', ['language' => 'English', 'passages' => 'Use {{language}} here']);

    expect($prompt->text)->toContain('Use {{language}} here');
});
