<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests(); // tests never reach the real HRIS or any other server
    }

    /**
     * An employee with the given portal roles (seeded from RolesAndPermissionsSeeder) and a profile.
     *
     * @param  list<string>  $roles
     * @param  array<string, mixed>  $profile
     */
    protected function employee(array $roles = ['employee'], array $profile = []): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        $user->employeeProfile()->create([
            'employee_number' => 'T-'.$user->id,
            'employee_category' => 'non_teaching',
            ...$profile,
        ]);
        $user->roles()->sync(Role::whereIn('slug', $roles)->pluck('id'));

        return $user;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
