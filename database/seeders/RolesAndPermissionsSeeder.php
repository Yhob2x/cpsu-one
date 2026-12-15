<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Reference data: the portal roles from the specification. Safe to re-run in any environment. */
class RolesAndPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'users.manage' => 'Manage employee accounts and role assignments',
        'systems.manage' => 'Manage the university system directory and system access',
        'announcements.manage' => 'Create and publish announcements',
        'audit.view' => 'View audit and login logs',
    ];

    /** Super Administrator is granted everything in code (Role::SUPER_ADMIN), so it needs no rows here. */
    public const ROLES = [
        'employee' => ['Employee', 'Baseline portal access for every employee.', []],
        'faculty' => ['Faculty', 'Teaching personnel.', []],
        'non-teaching' => ['Non-Teaching Personnel', 'Administrative and support personnel.', []],
        'office-admin' => ['Office Administrator', 'Publishes announcements.', ['announcements.manage']],
        'system-admin' => ['System Administrator', 'Operates the platform: roles, directory, audit.', [
            'users.manage', 'systems.manage', 'announcements.manage', 'audit.view',
        ]],
        Role::SUPER_ADMIN => ['Super Administrator', 'Full access, including assigning administrator roles.', []],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $slug => $name) {
            Permission::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }

        foreach (self::ROLES as $slug => [$name, $description, $permissions]) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description])
                ->permissions()
                ->sync(Permission::whereIn('slug', $permissions)->pluck('id'));
        }
    }
}
