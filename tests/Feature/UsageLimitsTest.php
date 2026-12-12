<?php

use App\Livewire\Materials\Ask;
use App\Livewire\Materials\Create;
use App\Livewire\Materials\Practice;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    Http::fake();
    $this->topic = Topic::factory()->for(Material::factory())->create();
    Question::factory()->for($this->topic)->create(['prompt' => 'Why is it green?']);
    $this->actingAs($this->topic->material->user);
    $this->practise = fn () => Livewire::test(Practice::class, ['material' => $this->topic->material, 'topic' => $this->topic->id])->call('nextQuestion');
});

test('too many AI actions in a minute ask the learner to wait', function () {
    config(['groundwork.ai_actions_per_minute' => 1]);

    ($this->practise)()->assertSee('Why is it green?')
        ->set('answer', 'Because of the chlorophyll in it')->call('mark')->assertHasErrors('answer');
    ($this->practise)()->assertSee('That was fast!')->assertDontSee('Why is it green?');
    Livewire::test(Ask::class, ['material' => $this->topic->material])->set('question', 'Why is it green?')->call('ask')->assertHasErrors('question');

    Http::assertNothingSent();
    $this->travel(61)->seconds();
    ($this->practise)()->assertSee('Why is it green?');
});

test('the daily AI limit counts per learner', function () {
    config(['groundwork.ai_actions_per_day' => 1]);
    ($this->practise)();
    $this->travel(5)->minutes();
    ($this->practise)()->assertSee('today\'s limit for the AI');

    $this->topic->material->user()->associate($other = User::factory()->create())->save();
    $this->actingAs($other);
    ($this->practise)()->assertSee('Why is it green?');
});

test('new materials are limited per day', function () {
    config(['groundwork.uploads_per_day' => 1]);
    $add = fn () => Livewire::test(Create::class)->set('source', 'text')->set('text', str_repeat('Plants make sugar from light. ', 20))->call('save');

    $add()->assertHasNoErrors();
    $add()->assertHasErrors('text')->assertSee('today\'s limit for new materials');
});
