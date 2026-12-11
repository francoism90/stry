<?php

declare(strict_types=1);

use Domain\Chapters\Models\Chapter;
use Domain\Users\Models\User;
use Domain\Videos\Models\Video;
use Spatie\Permission\Models\Role;

it('lets any user view a chapter', function () {
    $user = User::factory()->create();
    $chapter = Chapter::factory()->create();

    expect($user->can('view', $chapter))->toBeTrue();
});

it('lets any user create chapters', function () {
    $user = User::factory()->create();

    expect($user->can('create', Chapter::class))->toBeTrue();
});

it('forbids regular users from listing chapters', function () {
    $user = User::factory()->create();

    expect($user->can('viewAny', Chapter::class))->toBeFalse();
});

it('lets the owner of the video change its chapters', function (string $ability) {
    $owner = User::factory()->create();
    $chapter = Chapter::factory()->for(Video::factory()->for($owner))->create();

    expect($owner->can($ability, $chapter))->toBeTrue();
})->with(['update', 'delete', 'restore']);

it('forbids users from changing chapters of a video they do not own', function (string $ability) {
    $user = User::factory()->create();
    $chapter = Chapter::factory()->create();

    expect($user->can($ability, $chapter))->toBeFalse();
})->with(['update', 'delete', 'restore', 'forceDelete']);

it('forbids the owner of the video from force deleting its chapters', function () {
    $owner = User::factory()->create();
    $chapter = Chapter::factory()->for(Video::factory()->for($owner))->create();

    expect($owner->can('forceDelete', $chapter))->toBeFalse();
});

it('lets admins do anything with chapters', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);
    $chapter = Chapter::factory()->create();

    expect($admin->can($ability, $chapter))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['view', 'update', 'delete', 'restore', 'forceDelete']);
