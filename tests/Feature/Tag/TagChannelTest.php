<?php

declare(strict_types=1);

use Domain\Tags\Models\Tag;
use Domain\Users\Models\User;
use Modules\Api\Tags\Broadcasting\TagChannel;

it('lets any user join the channel of a tag', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create();

    expect((new TagChannel)->join($user, $tag))->toBeTrue();
});
