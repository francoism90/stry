<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Domain\Videos\Models\Video;
use Modules\Api\Media\Broadcasting\MediaChannel;

it('lets any user join the channel of media', function () {
    $user = User::factory()->create();
    $video = Video::factory()->create();
    createClipFor($video);

    expect((new MediaChannel)->join($user, $video->media()->sole()))->toBeTrue();
});
