<?php

namespace Tests\Feature\Settings;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Employee identity is admin-managed: the profile page is read-only and accounts cannot self-delete. */
class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_shows_the_employee_record()
    {
        $user = $this->employee(['employee', 'faculty'], ['position_title' => 'Instructor I']);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Profile')
                ->where('employee.email', $user->email)
                ->where('employee.employee_number', 'T-'.$user->id)
                ->where('employee.position_title', 'Instructor I'));
    }

    public function test_employees_cannot_change_their_own_identity_or_delete_their_account()
    {
        $user = $this->employee();

        $this->actingAs($user)
            ->patch('/settings/profile', ['name' => 'X', 'email' => 'x@example.com'])
            ->assertMethodNotAllowed();

        $this->delete('/settings/profile', ['password' => 'password'])->assertMethodNotAllowed();

        $this->assertNotNull($user->fresh());
        $this->assertNotSame('x@example.com', $user->fresh()->email);
    }
}
