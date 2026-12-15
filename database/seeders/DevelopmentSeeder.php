<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Role;
use App\Models\SystemCategory;
use App\Models\UniversitySystem;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * DEVELOPMENT DATA ONLY. Campus and office names, people and URLs below are samples, not CPSU records.
 * System URLs use the reserved .test domain until system owners confirm the real addresses.
 * Every account's password is "password".
 */
class DevelopmentSeeder extends Seeder
{
    /** Sample accounts use this reserved test domain and the factory password; local and testing only. */
    public const DEMO_DOMAIN = 'cpsu-one.test';

    public const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        $roles = Role::pluck('id', 'slug');

        $people = [
            ['Super Administrator', 'superadmin@cpsu-one.test', 'DEV-0001', 'non_teaching', 'Main Campus (sample)', 'MIS', ['employee', Role::SUPER_ADMIN]],
            ['System Administrator', 'sysadmin@cpsu-one.test', 'DEV-0002', 'non_teaching', 'Main Campus (sample)', 'MIS', ['employee', 'non-teaching', 'system-admin']],
            ['Office Administrator', 'officeadmin@cpsu-one.test', 'DEV-0003', 'non_teaching', 'Main Campus (sample)', 'HR', ['employee', 'non-teaching', 'office-admin']],
            ['Sample Faculty', 'gmarpalma@cpsu.edu.ph', 'DEV-0004', 'faculty', 'Satellite Campus 1 (sample)', 'ADMIN', ['employee', 'faculty']],
            ['Sample Employee', 'employee@cpsu-one.test', 'DEV-0005', 'non_teaching', 'Main Campus (sample)', 'RECORDS', ['employee', 'non-teaching']],
        ];

        foreach ($people as [$name, $email, $number, $category, $campus, $office, $roleSlugs]) {
            $user = User::factory()->create(['name' => $name, 'email' => $email]);
            $user->employeeProfile()->create([
                'employee_number' => $number,
                'employee_category' => $category,
                'employment_status' => 'Permanent',
                'position_title' => $name,
                'campus' => $campus,
                'office' => $office,
            ]);
            $user->roles()->sync($roles->only($roleSlugs)->values());
        }

        User::factory()->create(['name' => 'Inactive Employee', 'email' => 'inactive@cpsu-one.test', 'status' => 'inactive']);

        $hrCat = SystemCategory::create(['name' => 'Human Resources', 'sort_order' => 1]);
        $academic = SystemCategory::create(['name' => 'Academic', 'sort_order' => 2]);
        $admin = SystemCategory::create(['name' => 'Administrative', 'sort_order' => 3]);

        // The five systems named in the specification. Integration status for each is "to be assessed".
        $systems = [
            ['HRIS', 'Human Resource Information System', 'Employee records and HR services.', $hrCat, 'all_employees', 'users'],
            ['CISS', 'CISS', 'Faculty information and related services.', $academic, 'assigned', 'graduation-cap'],
            ['PROC', 'Procurement Management System', 'Purchase requests and procurement tracking.', $admin, 'assigned', 'shopping-cart'],
            ['DOCTRACK', 'Document Tracking System', 'Track routed documents across offices.', $admin, 'all_employees', 'file-search'],
            ['SUPPLY', 'Supply Inventory System', 'Supply requests and inventory.', $admin, 'assigned', 'package'],
        ];

        foreach ($systems as [$code, $name, $description, $category, $accessType, $icon]) {
            UniversitySystem::create([
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'system_category_id' => $category->id,
                'url' => 'https://'.strtolower($code).'.cpsu-one.test',
                'icon' => $icon,
                'access_type' => $accessType,
                'integration_method' => 'link',
            ]);
        }

        UniversitySystem::where('code', 'SUPPLY')->first()
            ->authorizedUsers()->attach(User::where('email', 'officeadmin@cpsu-one.test')->value('id'));

        $author = User::where('email', 'sysadmin@cpsu-one.test')->value('id');

        Announcement::create([
            'title' => 'Welcome to CPSU ONE (development)',
            'body' => "This is sample content for the development environment.\n\nUse the Services page to open the systems you are authorized to use.",
            'category' => 'general',
            'published_at' => now()->subDay(),
            'created_by' => $author,
        ]);

        Announcement::create([
            'title' => 'Scheduled maintenance notice (sample)',
            'body' => 'Sample advisory for everyone.',
            'category' => 'advisory',
            'published_at' => now()->subHours(3),
            'expires_at' => now()->addWeek(),
            'created_by' => $author,
        ]);
    }
}
