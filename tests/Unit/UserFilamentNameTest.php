<?php

use App\Models\User;

test('filament displays the username when available', function () {
    $user = new User([
        'name' => 'John Doe',
        'username' => 'johndoe',
    ]);

    expect($user->getFilamentName())->toBe('johndoe');
});

test('filament falls back to the name when username is missing', function () {
    $user = new User([
        'name' => 'John Doe',
    ]);

    expect($user->getFilamentName())->toBe('John Doe');
});
