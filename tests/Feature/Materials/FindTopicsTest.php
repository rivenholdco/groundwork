<?php

use App\Enums\MaterialStatus;
use App\Enums\TopicSource;
use App\Livewire\Materials\Show;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\FakeAi;

beforeEach(function () {
    $this->material = Material::factory()
        ->for(User::factory()->guest())
        ->create(['status' => MaterialStatus::FindingTopics]);
    foreach ([1, 2, 3] as $n) {
        Chunk::factory()->for($this->material)->create(['position' => $n, 'page' => $n, 'content' => "Passage about idea {$n}."]);
    }
    $this->actingAs($this->material->user);
});

test('the AI\'s topics are saved with their passages and shown', function () {
    FakeAi::answers(gemini: [['topics' => [
        ['title' => 'Light reactions', 'summary' => 'How light becomes ATP.', 'chunk_refs' => ['C1', 'C2']],
        ['title' => 'Calvin cycle', 'summary' => 'How ATP becomes sugar.', 'chunk_refs' => ['C3', 'C77']],
    ]]]);

    Livewire::test(Show::class, ['material' => $this->material])
        ->assertSee('Finding the topics')
        ->call('findTopics')
        ->assertDontSee('Finding the topics')
        ->assertSee(['Light reactions', 'Pages 1, 2', 'Calvin cycle', 'Page 3']);

    expect($this->material->refresh()->status)->toBe(MaterialStatus::Ready)
        ->and($this->material->topics->pluck('source')->unique()->all())->toBe([TopicSource::Ai]);
});

test('if the AI is down, topics are grouped by page and the learner is told', function () {
    FakeAi::answers(gemini: [503], groq: [503]);

    Livewire::test(Show::class, ['material' => $this->material])
        ->call('findTopics')
        ->assertSee(['grouped by page', 'Page 1', 'Page 3']);

    expect($this->material->refresh()->status)->toBe(MaterialStatus::Ready)
        ->and($this->material->topics)->toHaveCount(3);
});

test('topics are only created once', function () {
    FakeAi::answers(gemini: [['topics' => [['title' => 'One', 'summary' => 'Only one.', 'chunk_refs' => ['C1']]]]]);

    $page = Livewire::test(Show::class, ['material' => $this->material]);
    $page->call('findTopics')->call('findTopics');

    expect($this->material->topics()->count())->toBe(1);
    Http::assertSentCount(1);
});
