<?php

declare(strict_types=1);

use Domain\Media\Models\Media;
use Domain\Users\Models\User;
use Domain\Videos\Models\Video;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

it('lets any user view media', function () {
    $user = User::factory()->create();
    $video = Video::factory()->create();
    createClipFor($video);

    expect($user->can('view', $video->media()->sole()))->toBeTrue();
});

it('lets guests view media', function () {
    $video = Video::factory()->create();
    createClipFor($video);

    expect(Gate::forUser(null)->allows('view', $video->media()->sole()))->toBeTrue();
});

it('forbids the owner of the video from changing its media', function (string $ability) {
    $owner = User::factory()->create();
    $video = Video::factory()->for($owner)->create();
    createClipFor($video);

    expect($owner->can($ability, $video->media()->sole()))->toBeFalse();
})->with(['update', 'delete', 'restore', 'forceDelete']);

it('forbids regular users from listing and creating media', function (string $ability) {
    $user = User::factory()->create();

    expect($user->can($ability, Media::class))->toBeFalse();
})->with(['viewAny', 'create']);

it('lets admins do anything with media', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);
    $video = Video::factory()->create();
    createClipFor($video);

    expect($admin->can($ability, $video->media()->sole()))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['update', 'delete', 'restore', 'forceDelete']);
