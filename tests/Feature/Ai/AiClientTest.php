<?php

use App\Exceptions\AiUnavailable;
use App\Exceptions\InvalidAiOutput;
use App\Models\AiRun;
use App\Models\Material;
use App\Services\Ai\AiClient;
use App\Services\Ai\JsonSchema;
use App\Services\Ai\Prompt;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeAi;

beforeEach(function () {
    $this->material = Material::factory()->create();
    $this->ask = fn () => app(AiClient::class)->structured(
        $this->material,
        new Prompt('test', 'v1', 'Say hello.'),
        JsonSchema::object(['word' => JsonSchema::string()]),
        fn (array $output) => $output['word'] === 'bad' ? throw new InvalidAiOutput(['The word is bad.']) : $output['word'],
    );
});

test('Gemini answers first, and the run is logged', function () {
    FakeAi::answers(gemini: [['word' => 'hello']]);

    $result = ($this->ask)();

    expect($result->output)->toBe('hello');
    $run = AiRun::sole();
    expect($run->id)->toBe($result->runId)
        ->and($run->provider)->toBe('gemini')
        ->and($run->valid)->toBeTrue()
        ->and($run->output)->toBe(['word' => 'hello']);
});

test('Groq takes over when Gemini fails', function (int $status) {
    FakeAi::answers(gemini: [$status], groq: [['word' => 'hello']]);

    expect(($this->ask)()->output)->toBe('hello')
        ->and(AiRun::pluck('valid', 'provider')->all())->toBe(['gemini' => false, 'groq' => true]);
})->with(['rate limit' => 429, 'overloaded' => 503]);

test('an invalid answer is retried once, with the errors', function () {
    FakeAi::answers(gemini: [['word' => 'bad'], ['word' => 'better']]);

    expect(($this->ask)()->output)->toBe('better');
    Http::assertSent(fn (Request $request) => str_contains($request->body(), 'The word is bad.'));
    expect(AiRun::where('valid', false)->sole()->errors)->toBe(['The word is bad.']);
});

test('two invalid answers mean the AI is unavailable', function () {
    FakeAi::answers(gemini: [['word' => 'bad'], ['word' => 'bad']]);

    expect($this->ask)->toThrow(AiUnavailable::class);
});

test('when both providers fail, the AI is unavailable', function () {
    FakeAi::answers(gemini: [503], groq: [429]);

    expect($this->ask)->toThrow(AiUnavailable::class);
});

test('a valid answer to the same prompt is reused for the same material only', function () {
    FakeAi::answers(gemini: [['word' => 'hello'], ['word' => 'other']]);

    expect(($this->ask)()->output)->toBe('hello')
        ->and(($this->ask)()->output)->toBe('hello');
    Http::assertSentCount(1);

    $this->material = Material::factory()->create();
    expect(($this->ask)()->output)->toBe('other');
});
