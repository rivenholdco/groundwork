<?php

use App\Livewire\Materials\Show;
use App\Models\Attempt;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use App\Services\Rules\WeakTopicSelector;
use Livewire\Livewire;

beforeEach(function () {
    $this->material = Material::factory()->create();
    $this->actingAs($this->material->user);
    $this->topic = function (string $title, array $scores): Topic {
        $topic = Topic::factory()->for($this->material)->create(['title' => $title]);
        foreach ($scores as $score) {
            Attempt::factory()->for(Question::factory()->for($topic))->create(['score' => $score]);
        }

        return $topic;
    };
    $this->topics = fn () => $this->material->topics()->with('attempts')->get();
});

test('weak topics are the practised ones below 60, weakest first', function () {
    ($this->topic)('Good', [60]);
    ($this->topic)('Weak', [50]);
    ($this->topic)('Untouched', []);
    ($this->topic)('Weakest', [10]);

    expect((new WeakTopicSelector)->weakest(($this->topics)())->pluck('title')->all())->toBe(['Weakest', 'Weak']);
});

test('weak topics take turns, and a single weak topic repeats', function () {
    $selector = new WeakTopicSelector;
    $weakest = ($this->topic)('Weakest', [10]);

    expect($selector->next(($this->topics)(), $weakest->id)?->title)->toBe('Weakest');

    ($this->topic)('Weak', [50]);

    expect($selector->next(($this->topics)(), null)?->title)->toBe('Weakest')
        ->and($selector->next(($this->topics)(), $weakest->id)?->title)->toBe('Weak');
});

test('the newest answer counts most, so a topic can recover', function () {
    $topic = ($this->topic)('Recovered', [0, 0, 100, 100]);

    expect($topic->mastery())->toBe(83)->and($topic->isWeak())->toBeFalse();
});

test('the material page lists weak topics only when there are some', function () {
    ($this->topic)('Good', [90]);
    Livewire::test(Show::class, ['material' => $this->material])->assertSee('Mastery: 90%')->assertDontSee('Your weak topics');

    ($this->topic)('Hard one', [20]);
    Livewire::test(Show::class, ['material' => $this->material])->assertSeeInOrder(['Your weak topics', 'Hard one', '20%', 'Practise my weak topics']);
});
