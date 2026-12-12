<?php

use App\Models\Material;
use App\Models\User;

function guestLastSeen(int $daysAgo): User
{
    $guest = User::factory()->guest()->create()->forceFill(['last_active_at' => now()->subDays($daysAgo)]);
    $guest->save();

    return $guest;
}

test('the daily health check deletes guests who stayed away, with their materials', function () {
    Material::factory()->for(guestLastSeen(8))->create();
    $recent = guestLastSeen(6);
    $registered = User::factory()->create(['created_at' => now()->subYear()]);

    $this->get('/up')->assertOk();

    expect(User::pluck('id')->all())->toEqualCanonicalizing([$recent->id, $registered->id])
        ->and(Material::count())->toBe(0);
});

test('cleaning happens once a day', function () {
    $this->get('/up');
    guestLastSeen(8);

    $this->get('/up');
    expect(User::count())->toBe(1);

    $this->travel(25)->hours();
    $this->get('/up');
    expect(User::count())->toBe(0);
});

test('a visit keeps the guest account', function () {
    $guest = guestLastSeen(6);

    $this->actingAs($guest)->get(route('materials.index'))->assertOk();

    expect($guest->refresh()->last_active_at->isToday())->toBeTrue();
});
