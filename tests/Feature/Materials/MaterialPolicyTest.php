<?php

use App\Models\Material;
use App\Models\User;

test('learners can only view and delete their own materials', function () {
    $owner = User::factory()->guest()->create();
    $stranger = User::factory()->guest()->create();
    $material = Material::factory()->for($owner)->create();

    expect($owner->can('view', $material))->toBeTrue()
        ->and($owner->can('delete', $material))->toBeTrue()
        ->and($stranger->can('view', $material))->toBeFalse()
        ->and($stranger->can('delete', $material))->toBeFalse();
});

test('the shared demo account cannot delete its sample material', function () {
    $demo = User::factory()->create()->forceFill(['is_demo' => true]);
    $demo->save();
    $material = Material::factory()->for($demo)->create();

    expect($demo->can('view', $material))->toBeTrue()
        ->and($demo->can('delete', $material))->toBeFalse();
});
