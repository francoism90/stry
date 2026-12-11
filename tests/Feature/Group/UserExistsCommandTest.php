<?php

declare(strict_types=1);

use Domain\Users\Models\User;

use function Pest\Laravel\artisan;

it('fails when there are no users', function () {
    artisan('users:exists')->assertFailed();
});

it('succeeds when a user exists', function () {
    User::factory()->create();

    artisan('users:exists')->assertSuccessful();
});

it('only counts users with the given role', function () {
    $user = User::factory()->create();

    artisan('users:exists --super-admin')->assertFailed();

    $user->assignRole('super-admin');

    artisan('users:exists --super-admin')->assertSuccessful();
});

it('only counts users with the admin role', function () {
    $user = User::factory()->create();

    artisan('users:exists --admin')->assertFailed();

    $user->assignRole('admin');

    artisan('users:exists --admin')->assertSuccessful();
});
