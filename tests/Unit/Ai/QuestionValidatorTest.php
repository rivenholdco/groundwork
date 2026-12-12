<?php

use App\Enums\QuestionType;
use App\Exceptions\InvalidAiOutput;
use App\Models\Chunk;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\Validators\QuestionValidator;

beforeEach(function () {
    $chunks = new LabelledChunks(collect([
        (new Chunk)->forceFill(['id' => 'a', 'position' => 1, 'page' => 3, 'content' => 'Light hits the leaf. Water splits into oxygen. Sugar is made at night.']),
    ]));
    $this->validate = fn (array $output, QuestionType $type = QuestionType::Why) => app(QuestionValidator::class)->validate(
        ['prompt' => 'Why?', 'flawed_statement' => null, ...$output], $type, $chunks,
    );
});

function quotedPoint(string $quote): array
{
    return ['text' => "About: {$quote}", 'quote' => $quote, 'chunk_ref' => 'C1'];
}

test('key points with an invented quote are dropped and the rest are numbered', function () {
    $question = ($this->validate)(['key_points' => [
        quotedPoint('Plants dream at night'), quotedPoint('light hits the leaf'), quotedPoint('Water splits into oxygen'),
    ]]);

    expect($question['key_points'])->toBe([
        ['id' => 'K1', 'text' => 'About: light hits the leaf', 'quote' => 'Light hits the leaf.', 'chunk_id' => 'a', 'page' => 3],
        ['id' => 'K2', 'text' => 'About: Water splits into oxygen', 'quote' => 'Water splits into oxygen.', 'chunk_id' => 'a', 'page' => 3],
    ]);
});

test('a question needs two grounded key points, and the model is told which quotes failed', function () {
    try {
        ($this->validate)(['key_points' => [quotedPoint('Light hits the leaf'), quotedPoint('Plants dream at night')]]);
    } catch (InvalidAiOutput $e) {
        expect($e->errors)->toHaveCount(2)->and($e->errors[0])->toContain('Plants dream at night');

        return;
    }

    $this->fail('The question was accepted.');
});

test('only a spot-the-mistake question has a flawed statement, and it must have one', function () {
    $points = ['key_points' => [quotedPoint('Light hits the leaf'), quotedPoint('Water splits into oxygen')]];

    expect(($this->validate)([...$points, 'flawed_statement' => 'Sugar is made from air.'])['flawed_statement'])->toBeNull()
        ->and(fn () => ($this->validate)($points, QuestionType::SpotMistake))->toThrow(InvalidAiOutput::class);
});
