<?php

declare(strict_types=1);

use Domain\Profiles\Models\Profile;
use Domain\Users\Models\User;
use Spatie\Permission\Models\Role;

it('lets any user list and create profiles', function (string $ability) {
    $user = User::factory()->create();

    expect($user->can($ability, Profile::class))->toBeTrue();
})->with(['viewAny', 'create']);

it('lets the owner view and change their profile', function (string $ability) {
    $owner = User::factory()->create();
    $profile = Profile::factory()->for($owner)->create();

    expect($owner->can($ability, $profile))->toBeTrue();
})->with(['view', 'update', 'delete', 'restore']);

it('forbids users from viewing or changing a profile they do not own', function (string $ability) {
    $user = User::factory()->create();
    $profile = Profile::factory()->create();

    expect($user->can($ability, $profile))->toBeFalse();
})->with(['view', 'update', 'delete', 'restore', 'forceDelete']);

it('forbids the owner from force deleting their profile', function () {
    $owner = User::factory()->create();
    $profile = Profile::factory()->for($owner)->create();

    expect($owner->can('forceDelete', $profile))->toBeFalse();
});

it('lets admins do anything with profiles', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);
    $profile = Profile::factory()->create();

    expect($admin->can($ability, $profile))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['view', 'update', 'delete', 'restore', 'forceDelete']);
