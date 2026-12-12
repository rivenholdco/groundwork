<?php

use App\Models\User;

test('only registered users have credentials', function (bool $isGuest, bool $isDemo, bool $expected) {
    $user = (new User)->forceFill(['is_guest' => $isGuest, 'is_demo' => $isDemo]);

    expect($user->hasCredentials())->toBe($expected);
})->with([
    'registered' => [false, false, true],
    'guest' => [true, false, false],
    'demo' => [false, true, false],
]);
