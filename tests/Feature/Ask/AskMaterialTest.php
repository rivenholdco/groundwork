<?php

use App\Enums\CoverageDecision;
use App\Livewire\Materials\Ask;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\TutorQuestion;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\FakeAi;

const ABOUT_LIGHT = [1.0, 0.0];
const ABOUT_SUGAR = [0.0, 1.0];
const UNRELATED = [-1.0, 0.1];

beforeEach(function () {
    $this->material = Material::factory()->for(User::factory()->guest())->create();
    Chunk::factory()->for($this->material)->create(['position' => 1, 'page' => 3, 'content' => 'Light splits water into oxygen.']);
    Chunk::factory()->for($this->material)->create(['position' => 2, 'page' => 5, 'content' => 'The Calvin cycle builds sugar.']);
    $this->actingAs($this->material->user);
    $this->ask = fn (string $question) => Livewire::test(Ask::class, ['material' => $this->material])
        ->set('question', $question)
        ->call('ask');
});

function tutorAnswer(string $quote): array
{
    return ['covered' => true, 'answer' => 'Light splits the water.', 'quotes' => [['quote' => $quote, 'chunk_ref' => 'C1']]];
}

test('a covered question gets an answer with its quote and page', function () {
    FakeAi::answers(
        gemini: [tutorAnswer('light splits water into oxygen')],
        embeddings: [[ABOUT_LIGHT, ABOUT_LIGHT, ABOUT_SUGAR]],
    );

    ($this->ask)('What does light do?')
        ->assertSee(['Light splits the water.', 'Light splits water into oxygen.', 'Page 3'])
        ->assertDontSee('covered in your material');

    expect(TutorQuestion::sole())->covered->toBeTrue()->decided_by->toBe(CoverageDecision::Ai);
});

test('a question about something else is "not covered", without asking the AI', function () {
    FakeAi::answers(embeddings: [[UNRELATED, ABOUT_LIGHT, ABOUT_SUGAR]]);

    ($this->ask)('What is the capital of France?')
        ->assertHasNoErrors()
        ->assertSee('This isn\'t covered in your material.');

    expect(TutorQuestion::sole())->covered->toBeFalse()->decided_by->toBe(CoverageDecision::Retrieval);
    Http::assertSentCount(1);
});

test('the AI can also decide that a related question is not covered', function () {
    FakeAi::answers(
        gemini: [['covered' => false, 'answer' => 'Probably chlorophyll.', 'quotes' => []]],
        embeddings: [[ABOUT_LIGHT, ABOUT_LIGHT, ABOUT_SUGAR]],
    );

    ($this->ask)('Who discovered photosynthesis?')
        ->assertSee('This isn\'t covered in your material.')
        ->assertDontSee('Probably chlorophyll.');
});

test('an answer without a real quote is never shown', function () {
    $invented = tutorAnswer('Chlorophyll was found in 1817');
    FakeAi::answers(gemini: [$invented, $invented], embeddings: [[ABOUT_LIGHT, ABOUT_LIGHT, ABOUT_SUGAR]]);

    ($this->ask)('Who discovered photosynthesis?')
        ->assertDontSee('Light splits the water.')
        ->assertSee(['These parts of your material come closest', 'Light splits water into oxygen.', 'Page 3']);
});

test('without embeddings, matching words find the passages', function () {
    FakeAi::answers(gemini: [503], groq: [503], embeddings: [429]);

    ($this->ask)('How is sugar made?')
        ->assertSee(['These parts of your material come closest', 'The Calvin cycle builds sugar.', 'Page 5'])
        ->assertDontSee('Light splits water');
});

test('if nothing could be searched, the tutor does not claim it is not covered', function () {
    FakeAi::answers(embeddings: [429]);

    ($this->ask)('Bagaimana tumbuhan bernapas?')
        ->assertHasErrors('question')
        ->assertDontSee('covered in your material');

    expect(TutorQuestion::count())->toBe(0);
});

test('passages are embedded once, with the first question', function () {
    FakeAi::answers(embeddings: [[UNRELATED, ABOUT_LIGHT, ABOUT_SUGAR], [UNRELATED]]);

    ($this->ask)('What is the capital of France?');
    ($this->ask)('Who won the world cup?');

    expect($this->material->chunks()->get()->pluck('embedding')->all())->toEqual([ABOUT_LIGHT, ABOUT_SUGAR]);
    $texts = Http::recorded()->map(fn (array $call): int => count($call[0]->data()['requests']));
    expect($texts->all())->toBe([3, 1]);
});

test('a long material is embedded in rounds that fit the free quota', function () {
    Chunk::query()->delete();
    $rows = collect(range(1, 101))->map(fn (int $n) => ['material_id' => $this->material->id, 'position' => $n, 'page' => 1, 'content' => "Sugar fact {$n}"]);
    Chunk::query()->fillAndInsert($rows->all());
    FakeAi::answers(
        gemini: [['covered' => false, 'answer' => null, 'quotes' => []]],
        embeddings: [array_fill(0, 100, ABOUT_LIGHT), [UNRELATED, ABOUT_LIGHT, ABOUT_LIGHT]],
    );

    ($this->ask)('Tell me about sugar')->assertHasNoErrors();
    expect(Chunk::whereNull('embedding')->count())->toBe(2);

    ($this->ask)('What is the capital of France?')->assertSee('This isn\'t covered');
    expect(Chunk::whereNull('embedding')->count())->toBe(0);
});

test('the answer is asked for in the learner\'s language', function () {
    app()->setLocale('id');
    FakeAi::answers(
        gemini: [tutorAnswer('light splits water into oxygen')],
        embeddings: [[ABOUT_LIGHT, ABOUT_LIGHT, ABOUT_SUGAR]],
    );

    ($this->ask)('Apa yang dilakukan cahaya?')->assertSee('Halaman 3');

    Http::assertSent(fn (Request $request): bool => str_contains($request->body(), 'plain sentences in Bahasa Indonesia'));
});

test('learners cannot ask someone else\'s material', function () {
    $this->actingAs(User::factory()->create());

    ($this->ask)('What does light do?')->assertForbidden();
    expect(TutorQuestion::count())->toBe(0);
});
