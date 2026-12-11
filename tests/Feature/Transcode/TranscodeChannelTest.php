<?php

declare(strict_types=1);

use Domain\Transcodes\Models\Transcode;
use Domain\Users\Models\User;
use Modules\Api\Transcodes\Broadcasting\TranscodeChannel;

it('lets the owner join the channel of their transcode', function () {
    $owner = User::factory()->create();
    $transcode = Transcode::factory()->for($owner)->create();

    expect((new TranscodeChannel)->join($owner, $transcode))->toBeTrue();
});

it('forbids users from joining the channel of a transcode they do not own', function () {
    $user = User::factory()->create();
    $transcode = Transcode::factory()->create();

    expect((new TranscodeChannel)->join($user, $transcode))->toBeFalse();
});
