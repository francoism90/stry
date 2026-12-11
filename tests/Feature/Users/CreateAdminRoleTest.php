<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

it('creates the admin role on installs that do not have it', function () {
    Role::findByName('admin')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    (require database_path('migrations/2026_12_11_081714_create_admin_role.php'))->up();

    expect(User::factory()->create()->assignRole('admin')->isAdmin())->toBeTrue();
});

it('keeps the admin role and its users on installs that already have it', function () {
    $admin = User::factory()->create()->assignRole('admin');

    (require database_path('migrations/2026_12_11_081714_create_admin_role.php'))->up();

    expect(Role::query()->where('name', 'admin')->count())->toBe(1)
        ->and($admin->fresh()->hasRole('admin'))->toBeTrue();
});
