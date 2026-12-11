<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Spatie\Permission\Models\Role;

it('lets users view and update themselves', function (string $ability) {
    $user = User::factory()->create();

    expect($user->can($ability, $user))->toBeTrue();
})->with(['view', 'update']);

it('forbids users from deleting themselves', function (string $ability) {
    $user = User::factory()->create();

    expect($user->can($ability, $user))->toBeFalse();
})->with(['delete', 'restore', 'forceDelete']);

it('forbids users from acting on other users', function (string $ability) {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    expect($user->can($ability, $otherUser))->toBeFalse();
})->with(['view', 'update', 'delete', 'restore', 'forceDelete']);

it('forbids regular users from listing and creating users', function (string $ability) {
    $user = User::factory()->create();

    expect($user->can($ability, User::class))->toBeFalse();
})->with(['viewAny', 'create']);

it('lets admins act on regular users', function (string $ability) {
    Role::findOrCreate('admin');
    $admin = User::factory()->create()->assignRole('admin');
    $user = User::factory()->create();

    expect($admin->can($ability, $user))->toBeTrue();
})->with(['view', 'update', 'delete', 'restore', 'forceDelete']);

it('lets admins act on other admins', function () {
    Role::findOrCreate('admin');
    $admin = User::factory()->create()->assignRole('admin');
    $otherAdmin = User::factory()->create()->assignRole('admin');

    expect($admin->can('update', $otherAdmin))->toBeTrue();
});

it('forbids admins from acting on super-admins', function (string $ability) {
    Role::findOrCreate('admin');
    $admin = User::factory()->create()->assignRole('admin');
    $superAdmin = User::factory()->create()->assignRole('super-admin');

    expect($admin->can($ability, $superAdmin))->toBeFalse();
})->with(['view', 'update', 'delete', 'restore', 'forceDelete']);

it('forbids admins from creating users', function () {
    Role::findOrCreate('admin');
    $admin = User::factory()->create()->assignRole('admin');

    expect($admin->can('create', User::class))->toBeFalse();
});

it('lets admins list users', function () {
    Role::findOrCreate('admin');
    $admin = User::factory()->create()->assignRole('admin');

    expect($admin->can('viewAny', User::class))->toBeTrue();
});

it('lets super-admins act on anyone', function (string $ability) {
    $superAdmin = User::factory()->create()->assignRole('super-admin');
    $otherSuperAdmin = User::factory()->create()->assignRole('super-admin');

    expect($superAdmin->can($ability, $otherSuperAdmin))->toBeTrue();
})->with(['view', 'update', 'delete', 'restore', 'forceDelete']);

it('lets super-admins list and create users', function (string $ability) {
    $superAdmin = User::factory()->create()->assignRole('super-admin');

    expect($superAdmin->can($ability, User::class))->toBeTrue();
})->with(['viewAny', 'create']);
