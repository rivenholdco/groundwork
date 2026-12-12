<?php

use App\Livewire\Materials\Practice;
use App\Livewire\Materials\Show;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use Livewire\Livewire;
use Tests\Support\FakeAi;

beforeEach(function () {
    $this->topic = Topic::factory()->for(Material::factory())->create(['title' => 'Photosynthesis']);
    $this->actingAs($this->topic->material->user);
    $this->materialPage = fn () => Livewire::test(Show::class, ['material' => $this->topic->material]);

    $this->answer = function () {
        $chunk = Chunk::factory()->for($this->topic->material)->create();
        Question::factory()->for($this->topic)->create(['key_points' => [
            ['id' => 'K1', 'text' => 'Light splits water.', 'quote' => $chunk->content, 'chunk_id' => $chunk->id, 'page' => 1],
        ]]);

        return Livewire::test(Practice::class, ['material' => $this->topic->material, 'topic' => $this->topic->id])
            ->call('nextQuestion')->set('answer', 'This is what I think.')->call('mark');
    };
});

function marked(string $status): array
{
    return ['marks' => [['key_point' => 'K1', 'status' => $status, 'comment' => 'Comment.']], 'misconceptions' => [], 'feedback' => 'Feedback.'];
}

test('a weak answer makes the next question easier and the topic due tomorrow', function () {
    FakeAi::answers(gemini: [marked('missing')]);

    ($this->answer)()->assertSee(['Next review: in 1 day', 'Next question: level 1 of 3']);
    ($this->materialPage)()->assertSee('Next review: in 1 day')->assertDontSee('Due today');

    $this->travel(25)->hours();

    ($this->materialPage)()->assertSeeInOrder(['Due today', 'Photosynthesis', 'Review', 'Next review: today']);
});

test('a strong answer makes the next question harder and the review later', function () {
    FakeAi::answers(gemini: array_fill(0, 3, marked('covered')));

    ($this->answer)()->assertSee(['Next review: in 3 days', 'Next question: level 3 of 3']);

    $this->travel(73)->hours();
    ($this->answer)()->assertSee('Next review: in 7 days');

    $this->travel(8)->days();
    ($this->answer)()->assertSee('Reviews done');
    ($this->materialPage)()->assertDontSee('Due today');
});

test('a topic without answers has no review date', function () {
    ($this->materialPage)()->assertDontSee(['Next review', 'Due today']);
});
