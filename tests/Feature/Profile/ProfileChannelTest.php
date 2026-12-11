<?php

declare(strict_types=1);

use Domain\Profiles\Models\Profile;
use Domain\Users\Models\User;
use Modules\Api\Profiles\Broadcasting\ProfileChannel;

it('lets the owner join the channel of their profile', function () {
    $owner = User::factory()->create();
    $profile = Profile::factory()->for($owner)->create();

    expect((new ProfileChannel)->join($owner, $profile))->toBeTrue();
});

it('forbids users from joining the channel of a profile they do not own', function () {
    $user = User::factory()->create();
    $profile = Profile::factory()->create();

    expect((new ProfileChannel)->join($user, $profile))->toBeFalse();
});
