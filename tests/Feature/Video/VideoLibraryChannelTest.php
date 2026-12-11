<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Modules\Api\Videos\Broadcasting\VideoLibraryChannel;
use Spatie\Permission\Models\Role;

it('allows super-admins to join the shared videos channel', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    expect((new VideoLibraryChannel)->join($user))->toBeTrue();
});

it('forbids regular users from joining the shared videos channel', function () {
    $user = User::factory()->create();

    expect((new VideoLibraryChannel)->join($user))->toBeFalse();
});

it('allows admins to join the shared videos channel', function () {
    Role::findOrCreate('admin');
    $user = User::factory()->create()->assignRole('admin');

    expect((new VideoLibraryChannel)->join($user))->toBeTrue();
});
