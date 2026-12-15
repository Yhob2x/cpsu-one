<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\SystemCategory;
use App\Models\UniversitySystem;
use Illuminate\Database\Seeder;

/**
 * DEVELOPMENT DATA ONLY. Campus and office names, people and URLs below are samples, not CPSU records.
 * System URLs use the reserved .test domain until system owners confirm the real addresses.
 * No accounts: everyone signs in with Google (HRIS creates the account). Grant the first super-admin with
 * php artisan cpsu:make-super-admin <email> after that person signs in once.
 */
class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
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

        Announcement::create([
            'title' => 'Welcome to CPSU ONE (development)',
            'body' => "This is sample content for the development environment.\n\nUse the Services page to open the systems you are authorized to use.",
            'category' => 'general',
            'published_at' => now()->subDay(),
        ]);

        Announcement::create([
            'title' => 'Scheduled maintenance notice (sample)',
            'body' => 'Sample advisory for everyone.',
            'category' => 'advisory',
            'published_at' => now()->subHours(3),
            'expires_at' => now()->addWeek(),
        ]);
    }
}
