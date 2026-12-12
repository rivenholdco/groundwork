<?php

use App\Livewire\Materials\ExplainPoint;
use App\Livewire\Materials\Practice;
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

beforeEach(function () {
    $topic = Topic::factory()->for(Material::factory())->create();
    $chunk = Chunk::factory()->for($topic->material)->create([
        'position' => 1, 'page' => 7, 'content' => 'Light splits water into oxygen. The energy is stored as ATP for later.',
    ]);
    $topic->chunks()->attach($chunk);
    $this->question = Question::factory()->for($topic)->create(['key_points' => [
        ['id' => 'K1', 'text' => 'Light splits water.', 'quote' => 'Light splits water into oxygen.', 'chunk_id' => $chunk->id, 'page' => 7],
        ['id' => 'K2', 'text' => 'Energy becomes ATP.', 'quote' => 'The energy is stored as ATP', 'chunk_id' => $chunk->id, 'page' => 7],
    ]]);
    $this->actingAs($topic->material->user);
    $this->explain = fn () => Livewire::test(ExplainPoint::class, [
        'attempt' => Attempt::factory()->for($this->question)->create(['answer' => 'Plants drink sunlight']),
        'keyPointId' => 'K2',
    ])->call('explain');
});

function explanation(string $text, string $quote = 'the energy is stored as ATP for later'): array
{
    return ['explanation' => $text, 'quote' => $quote, 'chunk_ref' => 'C1'];
}

test('a missed idea is explained again, with a line from the material', function () {
    FakeAi::answers(gemini: [explanation('First the light arrives.'), explanation('Think of what is left over.')]);

    ($this->explain)()
        ->assertSee(['First the light arrives.', 'The energy is stored as ATP for later.', 'Page 7'])
        ->call('explain')
        ->assertSee(['First the light arrives.', 'Think of what is left over.'])
        ->tap(fn ($page) => expect(substr_count($page->html(), '<figure'))->toBe(1, 'The same line is shown only once.'));

    Http::assertSent(fn (Request $request): bool => str_contains($request->body(), 'Energy becomes ATP.')
        && str_contains($request->body(), 'Plants drink sunlight')
        && str_contains($request->body(), '- First the light arrives.')
        && str_contains($request->body(), 'As a comparison with the learner'));
});

test('an explanation the material does not back up is never shown', function () {
    $invented = explanation('ATP was discovered in 1929.', 'Karl Lohmann discovered ATP in 1929');
    FakeAi::answers(gemini: [$invented, $invented], groq: [503]);

    ($this->explain)()->assertHasErrors('explanation')->assertSee('The highlighted line above still has the answer.')->assertDontSee('1929');
});

test('only ideas that were missed or partly there can be explained again', function () {
    FakeAi::answers(gemini: [[
        'marks' => [['key_point' => 'K1', 'status' => 'covered', 'comment' => 'Yes.'], ['key_point' => 'K2', 'status' => 'partial', 'comment' => 'Almost.']],
        'misconceptions' => [], 'feedback' => 'Good.',
    ]]);

    $page = Livewire::test(Practice::class, ['material' => $this->question->topic->material, 'topic' => $this->question->topic_id])
        ->call('nextQuestion')->set('answer', 'Light splits the water.')->call('mark');

    expect(substr_count($page->html(), 'Explain it another way'))->toBe(1);
});

test('explanations count towards the AI limit', function () {
    FakeAi::answers(gemini: [explanation('First the light arrives.')]);
    config(['groundwork.ai_actions_per_minute' => 1]);

    ($this->explain)()->assertHasNoErrors()->call('explain')->assertHasErrors('explanation');
    Http::assertSentCount(1);
});

test('nobody can ask for explanations of someone else\'s answers', function () {
    Http::fake();
    $this->actingAs(User::factory()->create());

    ($this->explain)()->assertForbidden();
    Http::assertNothingSent();
});
