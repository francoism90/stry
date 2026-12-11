<?php

declare(strict_types=1);

use Domain\Transcodes\Models\Transcode;
use Domain\Users\Models\User;
use Spatie\Permission\Models\Role;

it('forbids regular users from listing and creating transcodes', function (string $ability) {
    $user = User::factory()->create();

    expect($user->can($ability, Transcode::class))->toBeFalse();
})->with(['viewAny', 'create']);

it('lets the owner view and change their transcode', function (string $ability) {
    $owner = User::factory()->create();
    $transcode = Transcode::factory()->for($owner)->create();

    expect($owner->can($ability, $transcode))->toBeTrue();
})->with(['view', 'update', 'delete', 'restore']);

it('forbids users from viewing or changing a transcode they do not own', function (string $ability) {
    $user = User::factory()->create();
    $transcode = Transcode::factory()->create();

    expect($user->can($ability, $transcode))->toBeFalse();
})->with(['view', 'update', 'delete', 'restore', 'forceDelete']);

it('forbids the owner from force deleting their transcode', function () {
    $owner = User::factory()->create();
    $transcode = Transcode::factory()->for($owner)->create();

    expect($owner->can('forceDelete', $transcode))->toBeFalse();
});

it('lets admins do anything with transcodes', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);
    $transcode = Transcode::factory()->create();

    expect($admin->can($ability, $transcode))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['view', 'update', 'delete', 'restore', 'forceDelete']);

it('lets admins list and create transcodes', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);

    expect($admin->can($ability, Transcode::class))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['viewAny', 'create']);
