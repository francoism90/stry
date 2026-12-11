<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Domain\Videos\Models\Video;
use Spatie\Permission\Models\Role;

it('lets any user view a verified video', function () {
    $user = User::factory()->create();
    $video = Video::factory()->create();

    expect($user->can('view', $video))->toBeTrue();
});

it('forbids viewing a pending video, even for its owner', function () {
    $owner = User::factory()->create();
    $video = Video::factory()->pending()->for($owner)->create();

    expect($owner->can('view', $video))->toBeFalse();
});

it('lets the owner change their video', function (string $ability) {
    $owner = User::factory()->create();
    $video = Video::factory()->for($owner)->create();

    expect($owner->can($ability, $video))->toBeTrue();
})->with(['update', 'delete', 'restore']);

it('forbids users from changing a video they do not own', function (string $ability) {
    $user = User::factory()->create();
    $video = Video::factory()->create();

    expect($user->can($ability, $video))->toBeFalse();
})->with(['update', 'delete', 'restore', 'forceDelete']);

it('forbids the owner from force deleting their video', function () {
    $owner = User::factory()->create();
    $video = Video::factory()->for($owner)->create();

    expect($owner->can('forceDelete', $video))->toBeFalse();
});

it('forbids regular users from listing and creating videos', function (string $ability) {
    $user = User::factory()->create();

    expect($user->can($ability, Video::class))->toBeFalse();
})->with(['viewAny', 'create']);

it('lets admins do anything with videos', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);
    $video = Video::factory()->pending()->create();

    expect($admin->can($ability, $video))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['view', 'update', 'delete', 'restore', 'forceDelete']);

it('lets admins list and create videos', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);

    expect($admin->can($ability, Video::class))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['viewAny', 'create']);
