<?php

use App\Models\User;

test('only registered users have credentials', function () {
    expect((new User)->hasCredentials())->toBeTrue()
        ->and((new User)->forceFill(['is_guest' => true])->hasCredentials())->toBeFalse();
});
