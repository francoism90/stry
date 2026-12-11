<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Modules\Api\Users\Broadcasting\UserChannel;

it('lets users join their own channel', function () {
    $user = User::factory()->create();

    expect((new UserChannel)->join($user, $user))->toBeTrue();
});

it('forbids users from joining the channel of another user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    expect((new UserChannel)->join($user, $otherUser))->toBeFalse();
});
