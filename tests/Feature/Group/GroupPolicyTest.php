<?php

declare(strict_types=1);

use Domain\Groups\Models\Group;
use Domain\Users\Models\User;
use Spatie\Permission\Models\Role;

it('lets any user list and create groups', function (string $ability) {
    $user = User::factory()->create();

    expect($user->can($ability, Group::class))->toBeTrue();
})->with(['viewAny', 'create']);

it('lets the owner view their group of any type', function (string $type) {
    $owner = User::factory()->create();
    $group = Group::factory()->{$type}()->for($owner)->create();

    expect($owner->can('view', $group))->toBeTrue();
})->with(['custom', 'mixer', 'saved', 'viewed']);

it('forbids users from viewing a group they do not own', function () {
    $user = User::factory()->create();
    $group = Group::factory()->custom()->create();

    expect($user->can('view', $group))->toBeFalse();
});

it('lets the owner change their custom group', function (string $ability) {
    $owner = User::factory()->create();
    $group = Group::factory()->custom()->for($owner)->create();

    expect($owner->can($ability, $group))->toBeTrue();
})->with(['update', 'delete', 'restore']);

it('forbids the owner from changing a group stry manages for them', function (string $type, string $ability) {
    $owner = User::factory()->create();
    $group = Group::factory()->{$type}()->for($owner)->create();

    expect($owner->can($ability, $group))->toBeFalse();
})->with(['mixer', 'saved', 'viewed'])->with(['update', 'delete', 'restore']);

it('forbids users from changing a custom group they do not own', function (string $ability) {
    $user = User::factory()->create();
    $group = Group::factory()->custom()->create();

    expect($user->can($ability, $group))->toBeFalse();
})->with(['update', 'delete', 'restore']);

it('forbids the owner from force deleting their custom group', function () {
    $owner = User::factory()->create();
    $group = Group::factory()->custom()->for($owner)->create();

    expect($owner->can('forceDelete', $group))->toBeFalse();
});

it('lets admins do anything with groups', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);
    $group = Group::factory()->mixer()->create();

    expect($admin->can($ability, $group))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['view', 'update', 'delete', 'restore', 'forceDelete']);
