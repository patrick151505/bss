<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * dashboard.activity — open the Activity dashboard (was open to everyone).
 * blotter.reports / health.reports — the Reports page, its print/CSV, and the
 * list print/CSV exports (were covered by .view).
 *
 * Existing roles keep what they could do before: every role gets
 * dashboard.activity, and roles that view Blotter / Health get their reports.
 * Admins can take them away on the Roles page.
 */
return new class extends Migration {
    private const NEW = [
        'dashboard.activity' => null,
        'blotter.reports'    => 'blotter.view',
        'health.reports'     => 'health.view',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::NEW as $name => $from) {
            $perm = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            foreach (Role::with('permissions')->get() as $role) {
                if ($role->name === 'Super Admin' || $from === null || $role->hasPermissionTo($from)) {
                    $role->givePermissionTo($perm);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', array_keys(self::NEW))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
