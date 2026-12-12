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
