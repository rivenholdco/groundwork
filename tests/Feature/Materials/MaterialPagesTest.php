<?php

use App\Livewire\Materials\Index;
use App\Livewire\Materials\Show;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->guest()->create();
    $this->material = Material::factory()->for($this->user)->create(['title' => 'Cell biology']);
    $this->others = Material::factory()->create(['title' => 'Someone else\'s notes']);
    $this->actingAs($this->user);
});

test('learners only see their own materials in the list', function () {
    $this->get(route('materials.index'))->assertSee('Cell biology')->assertDontSee('Someone else');
});

test('the material page shows its passages, safely escaped', function () {
    Chunk::factory()->for($this->material)->create(['page' => 7, 'content' => '<script>alert(1)</script> ATP stores energy.']);

    $this->get(route('materials.show', $this->material))
        ->assertOk()
        ->assertSee('Page 7')
        ->assertSee('ATP stores energy.')
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('guests cannot open or delete each other\'s materials', function () {
    $this->get(route('materials.show', $this->others))->assertForbidden();
    Livewire::test(Index::class)->call('delete', $this->others->id)->assertForbidden();

    expect($this->others->fresh())->not->toBeNull();
});

test('learners can delete their material from the list or its own page', function () {
    $second = Material::factory()->for($this->user)->create();

    Livewire::test(Index::class)->call('delete', $this->material->id)->assertDontSee('Cell biology');
    Livewire::test(Show::class, ['material' => $second])->call('delete')->assertRedirect(route('materials.index'));

    expect($this->user->materials()->count())->toBe(0);
});
