<?php

use App\Enums\Locale;
use App\Enums\MarkedBy;
use App\Enums\QuestionType;
use App\Livewire\Materials\Practice;
use App\Livewire\Materials\Show;
use App\Models\Attempt;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\FakeAi;

const GOOD_ANSWER = 'Light splits water and that makes ATP for the plant.';

beforeEach(function () {
    $this->material = Material::factory()->for(User::factory()->guest())->create();
    $chunk = Chunk::factory()->for($this->material)->create([
        'position' => 4, 'page' => 7, 'content' => 'In the leaf, light splits water into oxygen. The energy is stored as ATP.',
    ]);
    $this->topic = Topic::factory()->for($this->material)->create(['title' => 'Light reactions']);
    $this->topic->chunks()->attach($chunk);
    $this->actingAs($this->material->user);
    $this->practise = fn (?Topic $topic = null) => Livewire::test(Practice::class, ['material' => $this->material, 'topic' => $topic?->id]);
});

function aiQuestion(string $prompt = 'Why do plants need light?'): array
{
    return ['prompt' => $prompt, 'flawed_statement' => null, 'key_points' => [
        ['text' => 'Light splits water.', 'quote' => 'light splits water into oxygen', 'chunk_ref' => 'C4'],
        ['text' => 'Energy becomes ATP.', 'quote' => 'The energy is stored as ATP', 'chunk_ref' => 'C4'],
    ]];
}

function aiMarks(string $first, string $second, array $misconceptions = []): array
{
    return [
        'marks' => [
            ['key_point' => 'K1', 'status' => $first, 'comment' => 'About the water.'],
            ['key_point' => 'K2', 'status' => $second, 'comment' => 'About the energy.'],
        ],
        'misconceptions' => $misconceptions,
        'feedback' => 'Keep going.',
    ];
}

test('a good answer scores high', function () {
    FakeAi::answers(gemini: [aiQuestion(), aiMarks('covered', 'covered')]);

    ($this->practise)($this->topic)
        ->assertSee('Writing a question')
        ->call('nextQuestion')
        ->assertSee(['Light reactions', 'Why do plants need light?'])
        ->assertDontSee('Light splits water.')
        ->set('answer', GOOD_ANSWER)
        ->call('mark')
        ->assertSee(['100', 'Keep going.', 'You got this', 'Mastery: 100%']);

    expect(Attempt::sole())->score->toBe(100)->marked_by->toBe(MarkedBy::Ai)->answer->toBe(GOOD_ANSWER);
});

test('a bad answer shows what is missing, with the exact quote and page', function () {
    FakeAi::answers(gemini: [aiQuestion(), aiMarks('missing', 'partial', [
        ['claim' => 'Plants eat soil.', 'correction' => 'They store energy as ATP.', 'quote' => 'energy is stored as ATP', 'chunk_ref' => 'C4'],
    ])]);

    ($this->practise)($this->topic)
        ->call('nextQuestion')
        ->set('answer', 'Because plants eat soil')
        ->call('mark')
        ->assertSee(['25', 'Missing', 'Light splits water.', 'light splits water into oxygen', 'Page 7', 'Partly there'])
        ->assertSee(['Your material says something else', 'Plants eat soil.']);
});

test('two bad answers make the topic weak at once', function () {
    FakeAi::answers(gemini: [
        aiQuestion(), aiMarks('missing', 'missing'),
        aiQuestion('What if there were no light?'), aiMarks('missing', 'partial'),
    ]);
    $materialPage = fn () => Livewire::test(Show::class, ['material' => $this->material]);
    $materialPage()->assertDontSee('Your weak topics');

    $page = ($this->practise)($this->topic);
    foreach ([1, 2] as $round) {
        $page->call('nextQuestion')->set('answer', 'I have no idea at all')->call('mark');
    }

    $page->assertSee(['Mastery: 15%', 'Weak']);
    $materialPage()->assertSeeInOrder(['Your weak topics', 'Light reactions', '15%']);
    ($this->practise)()->assertSee('Practise my weak topics');
});

test('weak topic practice picks the weakest topic, or says there is none', function () {
    ($this->practise)()->call('nextQuestion')->assertSee('You have no weak topics right now.');

    Attempt::factory()->for(Question::factory()->for($this->topic))->create(['score' => 10]);
    FakeAi::answers(gemini: [aiQuestion()]);

    ($this->practise)()->call('nextQuestion')->assertSee(['Light reactions', 'Why do plants need light?']);
});

test('if the AI is down while marking, the learner marks their own answer', function () {
    FakeAi::answers(gemini: [aiQuestion(), 503], groq: [503]);

    ($this->practise)($this->topic)
        ->call('nextQuestion')
        ->set('answer', GOOD_ANSWER)
        ->call('mark')
        ->assertSee(['check your answer yourself', 'Light splits water.', 'light splits water into oxygen'])
        ->call('saveSelfMarks')
        ->assertHasErrors(['selfMarks.K1', 'selfMarks.K2'])
        ->set('selfMarks', ['K1' => 'covered', 'K2' => 'perfect'])
        ->call('saveSelfMarks')
        ->assertHasErrors('selfMarks.K2')
        ->set('selfMarks', ['K1' => 'covered', 'K2' => 'missing'])
        ->call('saveSelfMarks')
        ->assertSee(['self-marked', '50']);

    expect(Attempt::sole())->score->toBe(50)->marked_by->toBe(MarkedBy::Learner);
});

test('a question the material cannot back up is never shown', function () {
    $invented = aiQuestion('Why is the sky blue?');
    $invented['key_points'][0]['quote'] = 'The sky scatters blue light';
    FakeAi::answers(gemini: [$invented, $invented]);

    ($this->practise)($this->topic)
        ->call('nextQuestion')
        ->assertSee('We could not write a good question for this topic.')
        ->assertDontSee('Why is the sky blue?');

    expect(Question::count())->toBe(0);
});

test('a very short answer gets a nudge instead of an AI call', function () {
    FakeAi::answers(gemini: [aiQuestion()]);

    ($this->practise)($this->topic)
        ->call('nextQuestion')
        ->set('answer', 'no idea')
        ->call('mark')
        ->assertHasErrors('answer')
        ->assertSee('Please write a bit more');

    Http::assertSentCount(1);
});

test('an unanswered question is reused, and an answer is only marked once', function () {
    FakeAi::answers(gemini: [aiQuestion(), aiMarks('covered', 'covered')]);

    ($this->practise)($this->topic)->call('nextQuestion');
    ($this->practise)($this->topic)->call('nextQuestion')
        ->set('answer', GOOD_ANSWER)->call('mark')->call('mark');

    expect(Question::count())->toBe(1)->and(Attempt::count())->toBe(1);
    Http::assertSentCount(2);
});

test('question types take turns, and earlier questions and the language reach the prompt', function () {
    $this->material->user->update(['locale' => Locale::Indonesian]);
    $earlier = Question::factory()->for($this->topic)->create(['type' => QuestionType::Why, 'prompt' => 'An earlier question?']);
    Attempt::factory()->for($earlier)->create();
    FakeAi::answers(gemini: [aiQuestion()]);

    ($this->practise)($this->topic)->call('nextQuestion');

    expect(Question::latest('id')->first())->type->toBe(QuestionType::WhatIf)->locale->toBe(Locale::Indonesian);
    Http::assertSent(fn (Request $request): bool => str_contains($request->body(), 'An earlier question?')
        && str_contains($request->body(), 'Indonesia'));
});

test('learners cannot practise someone else\'s material, or a topic from another material', function () {
    $other = Topic::factory()->create();

    $this->get(route('materials.practice', $other->material))->assertForbidden();
    $this->get(route('materials.practice', [$this->material, $other]))->assertNotFound();
    $this->get(route('materials.practice', [$this->material, $this->topic]))->assertOk();
});
