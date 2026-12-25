<?php

declare(strict_types=1);

use Domain\Chapters\Models\Chapter;
use Domain\Groups\Models\Group;
use Domain\Media\Models\Media;
use Domain\Profiles\Models\Profile;
use Domain\Tags\Models\Tag;
use Domain\Transcodes\Models\Transcode;
use Domain\Users\Models\User;
use Domain\Videos\Models\Video;
use Modules\Api\Chapters\Resources\ChapterResource;
use Modules\Api\Groups\Resources\GroupResource;
use Modules\Api\Media\Resources\MediaResource;
use Modules\Api\Profiles\Resources\ProfileResource;
use Modules\Api\Tags\Resources\TagResource;
use Modules\Api\Transcodes\Resources\TranscodeResource;
use Modules\Api\Users\Resources\UserResource;
use Modules\Api\Videos\Resources\VideoResource;
use Modules\Api\Videos\Resources\VideoResourceCollection;

it('converts a model to its api resource', function (string $model, string $resource) {
    expect((new $model)->toResource())->toBeInstanceOf($resource);
})->with([
    'chapter' => [Chapter::class, ChapterResource::class],
    'group' => [Group::class, GroupResource::class],
    'media' => [Media::class, MediaResource::class],
    'profile' => [Profile::class, ProfileResource::class],
    'tag' => [Tag::class, TagResource::class],
    'transcode' => [Transcode::class, TranscodeResource::class],
    'user' => [User::class, UserResource::class],
    'video' => [Video::class, VideoResource::class],
]);

it('converts videos to the collection that loads their group memberships', function () {
    expect(Video::make()->newCollection([new Video])->toResourceCollection())
        ->toBeInstanceOf(VideoResourceCollection::class);
});
