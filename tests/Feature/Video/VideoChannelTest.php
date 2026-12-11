<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Domain\Videos\Models\Video;
use Modules\Api\Videos\Broadcasting\VideoChannel;

it('lets users join the channel of a verified video', function () {
    $user = User::factory()->create();
    $video = Video::factory()->create();

    expect((new VideoChannel)->join($user, $video))->toBeTrue();
});

it('forbids users from joining the channel of a pending video', function () {
    $owner = User::factory()->create();
    $video = Video::factory()->pending()->for($owner)->create();

    expect((new VideoChannel)->join($owner, $video))->toBeFalse();
});
