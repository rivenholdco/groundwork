<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('the landing page offers the guest and demo buttons', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Try it now')
        ->assertSee('Open the demo');
});

test('"try it now" creates a private guest account and signs in', function () {
    $this->post(route('guest.store'))->assertRedirect(route('materials.index'));

    $guest = User::sole();
    expect($guest->is_guest)->toBeTrue()
        ->and($guest->email)->toBeNull()
        ->and($guest->id)->toBeUuid();
    $this->assertAuthenticatedAs($guest);
});

test('each visitor gets their own guest account', function () {
    $this->post(route('guest.store'));
    $this->post(route('logout'));
    $this->post(route('guest.store'));

    expect(User::where('is_guest', true)->count())->toBe(2);
});

test('"open the demo" signs in to the seeded demo account', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post(route('demo.store'))->assertRedirect(route('materials.index'));

    expect(auth()->user()->is_demo)->toBeTrue();
});

test('guests and the demo account cannot open account settings', function (array $flags) {
    $user = User::factory()->create()->forceFill($flags);
    $user->save();

    $this->actingAs($user)->get(route('profile.edit'))->assertForbidden();
    $this->get(route('materials.index'))->assertOk()->assertDontSee(route('profile.edit'));
})->with([
    'guest' => [['is_guest' => true]],
    'demo' => [['is_demo' => true]],
]);

test('materials require a session', function () {
    $this->get(route('materials.index'))->assertRedirect(route('login'));
});
