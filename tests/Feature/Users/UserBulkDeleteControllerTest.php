<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Modules\Web\Users\Controllers\UserBulkDeleteController;
use Spatie\Permission\Models\Role;

it('deletes the selected users', function () {
    $admin = User::factory()->create()->assignRole('super-admin');
    $users = User::factory()->count(2)->create();
    $other = User::factory()->create();

    $response = $this->actingAs($admin)->post(action(UserBulkDeleteController::class), [
        'users' => $users->pluck('ulid')->all(),
    ]);

    $response->assertRedirect();
    $users->each(fn (User $user) => expect($user->fresh()->trashed())->toBeTrue());
    expect($other->fresh()->trashed())->toBeFalse();
});

it('forbids deleting your own account along with others', function () {
    $admin = User::factory()->create()->assignRole('super-admin');
    $other = User::factory()->create();

    $response = $this->actingAs($admin)->post(action(UserBulkDeleteController::class), [
        'users' => [$other->ulid, $admin->ulid],
    ]);

    $response->assertForbidden();
    expect($admin->fresh()->trashed())->toBeFalse()
        ->and($other->fresh()->trashed())->toBeFalse();
});

it('forbids an admin from deleting a super-admin along with others', function () {
    Role::findOrCreate('admin');
    $admin = User::factory()->create()->assignRole('admin');
    $superAdmin = User::factory()->create()->assignRole('super-admin');
    $other = User::factory()->create();

    $response = $this->actingAs($admin)->post(action(UserBulkDeleteController::class), [
        'users' => [$other->ulid, $superAdmin->ulid],
    ]);

    $response->assertForbidden();
    expect($superAdmin->fresh()->trashed())->toBeFalse()
        ->and($other->fresh()->trashed())->toBeFalse();
});

it('forbids regular users from deleting users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $response = $this->actingAs($user)->post(action(UserBulkDeleteController::class), [
        'users' => [$other->ulid],
    ]);

    $response->assertForbidden();
    expect($other->fresh()->trashed())->toBeFalse();
});

it('requires users that exist', function () {
    $admin = User::factory()->create()->assignRole('super-admin');

    $response = $this->actingAs($admin)->post(action(UserBulkDeleteController::class), [
        'users' => ['unknown'],
    ]);

    $response->assertInvalid(['users.0' => 'The selected users.0 is invalid.']);
});
