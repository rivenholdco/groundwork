<?php

use App\Livewire\Materials\Ask;
use App\Livewire\Materials\Practice;
use App\Models\Material;
use App\Models\User;
use App\Services\Ai\Validators\QuoteValidator;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\FakeAi;

beforeEach(function () {
    $this->post(route('demo.store'))->assertRedirect();
    $this->material = Material::sole();
});

test('the demo opens with topics, answers and weak topics', function () {
    $this->get(route('materials.show', $this->material))
        ->assertOk()
        ->assertSeeInOrder(['Plate tectonics (sample)', 'Your weak topics', 'Convergent boundaries and subduction zones', '0%', 'Due today', 'Seafloor spreading', 'Mastery: 100%', 'Next review: in 2 days']);
});

test('every visitor gets a private copy', function () {
    $this->post(route('logout'));
    $this->post(route('demo.store'));

    expect(User::count())->toBe(2)->and(Material::count())->toBe(2);
    $this->get(route('materials.show', $this->material))->assertForbidden();
});

test('every quote in the demo stands in the passage it points to', function () {
    $passages = $this->material->chunks()->get()->keyBy('id');
    $questions = $this->material->topics()->with('questions.attempts')->get()->flatMap->questions;
    $quotes = $questions->flatMap(fn ($question) => [
        ...$question->key_points,
        ...$question->attempts->flatMap->misconceptions,
    ]);

    expect($quotes->count())->toBeGreaterThan(50);
    $quotes->each(fn (array $quote) => expect((new QuoteValidator)->findIn($quote['quote'], $passages[$quote['chunk_id']]->content))->toBe($quote['quote']));
});

test('practice starts without the AI, in both languages', function () {
    Http::fake();
    $practise = fn () => Livewire::test(Practice::class, ['material' => $this->material])->call('nextQuestion')->instance()->question;

    expect($practise()->locale->value)->toBe('en');
    app()->setLocale('id');
    expect($practise()->locale->value)->toBe('id');
    Http::assertNothingSent();
});

test('only the question needs a vector, because the demo\'s passages have theirs', function () {
    $opposite = array_map(fn (float|int $value): float => -$value, $this->material->chunks()->first()->embedding);
    FakeAi::answers(embeddings: [[$opposite]]);

    Livewire::test(Ask::class, ['material' => $this->material])
        ->set('question', 'What is the capital of France?')
        ->call('ask')
        ->assertSee('This isn\'t covered in your material.');
});
