<?php

declare(strict_types=1);

use Domain\Tags\Models\Tag;
use Domain\Users\Models\User;
use Spatie\Permission\Models\Role;

it('lets any user list tags', function () {
    $user = User::factory()->create();

    expect($user->can('viewAny', Tag::class))->toBeTrue();
});

it('lets any user view a tag', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create();

    expect($user->can('view', $tag))->toBeTrue();
});

it('forbids regular users from creating tags', function () {
    $user = User::factory()->create();

    expect($user->can('create', Tag::class))->toBeFalse();
});

it('lets the owner change their tag', function (string $ability) {
    $owner = User::factory()->create();
    $tag = Tag::factory()->for($owner)->create();

    expect($owner->can($ability, $tag))->toBeTrue();
})->with(['update', 'delete', 'restore']);

it('forbids users from changing a tag they do not own', function (string $ability) {
    $user = User::factory()->create();
    $tag = Tag::factory()->for(User::factory())->create();

    expect($user->can($ability, $tag))->toBeFalse();
})->with(['update', 'delete', 'restore', 'forceDelete']);

it('forbids users from changing a tag without an owner', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create();

    expect($user->can('update', $tag))->toBeFalse();
});

it('forbids the owner from force deleting their tag', function () {
    $owner = User::factory()->create();
    $tag = Tag::factory()->for($owner)->create();

    expect($owner->can('forceDelete', $tag))->toBeFalse();
});

it('lets admins do anything with tags', function (string $role, string $ability) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);
    $tag = Tag::factory()->for(User::factory())->create();

    expect($admin->can($ability, $tag))->toBeTrue();
})->with(['admin', 'super-admin'])->with(['update', 'delete', 'restore', 'forceDelete']);

it('lets admins create tags', function (string $role) {
    Role::findOrCreate($role);
    $admin = User::factory()->create()->assignRole($role);

    expect($admin->can('create', Tag::class))->toBeTrue();
})->with(['admin', 'super-admin']);
