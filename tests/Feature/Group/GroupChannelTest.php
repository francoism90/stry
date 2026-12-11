<?php

declare(strict_types=1);

use Domain\Groups\Models\Group;
use Domain\Users\Models\User;
use Modules\Api\Groups\Broadcasting\GroupChannel;

it('lets the owner join the channel of their group', function () {
    $owner = User::factory()->create();
    $group = Group::factory()->for($owner)->create();

    expect((new GroupChannel)->join($owner, $group))->toBeTrue();
});

it('forbids users from joining the channel of a group they do not own', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create();

    expect((new GroupChannel)->join($user, $group))->toBeFalse();
});
