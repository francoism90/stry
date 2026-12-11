<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * The admin role was never seeded, so assigning it (users:create --admin) failed on every install.
     */
    public function up(): void
    {
        Role::findOrCreate('admin');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
