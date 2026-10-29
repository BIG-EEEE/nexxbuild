<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * The five roles and the granular permission set from M0 §F. Roles are
 * named bundles of permissions, nothing more — every authorization check
 * in the app goes through a permission (often policy-wrapped), never a
 * role-name string.
 */
class RolePermissionSeeder extends Seeder
{
    private const PERMISSIONS = [
        'view-projects',
        'create-projects',
        'update-projects',
        'delete-projects',
        'manage-all-projects',
        'view-clients',
        'manage-clients',
        'manage-website',
        'manage-products',
        'manage-orders',
        'manage-users',
        'manage-settings',
        // M12: business analytics (Super Admin + Admin, same boundary as
        // manage-orders/manage-products — Admin already sees these prices
        // in the Orders/Products workspaces, so gating analytics tighter
        // than that would be inconsistent, not more secure).
        'view-analytics',
        // M12: platform email/SMS configuration, templates, logs, and
        // broadcasts — Super-Admin-only, same boundary as manage-settings
        // (credentials + mass-messaging capability, not ordinary
        // commerce/project operations).
        'manage-communications',
    ];

    private const ROLE_PERMISSIONS = [
        'Super Admin' => self::PERMISSIONS, // every permission, including manage-users/manage-settings
        'Admin' => [
            'view-projects', 'create-projects', 'update-projects', 'delete-projects', 'manage-all-projects',
            'view-clients', 'manage-clients',
            'manage-website', 'manage-products', 'manage-orders',
            'view-analytics',
        ],
        'Project Manager' => [
            'view-projects', 'create-projects', 'update-projects', 'delete-projects', 'manage-all-projects',
            'view-clients', 'manage-clients',
        ],
        'Developer' => [
            'view-projects', 'update-projects',
        ],
        'Client' => [
            'view-projects',
        ],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission);
        }

        foreach (self::ROLE_PERMISSIONS as $role => $permissions) {
            Role::findOrCreate($role)->syncPermissions($permissions);
        }
    }
}
