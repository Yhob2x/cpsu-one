<?php

namespace Tests\Feature\Settings;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Employee identity is admin-managed: the profile page is read-only and accounts cannot self-delete. */
class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    private const HRIS_EMPLOYEE = 'https://hris.test/api/v1/employees/123';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.hris.url' => 'https://hris.test/api', 'services.hris.token' => 'test-token']);
    }

    public function test_profile_shows_only_the_live_hris_fields()
    {
        $user = $this->employee(['employee', 'faculty'], ['position_title' => 'Instructor I']);
        $user->forceFill(['hris_employee_id' => 123])->save();
        Http::fake([self::HRIS_EMPLOYEE => Http::response(['data' => [
            'id' => 123, 'fullname' => 'JUAN SANTOS DELA CRUZ', 'campus' => 'CPSU Main', 'office' => 'REGISTRAR',
            'account_status' => 'Active', 'org_email' => 'juan@cpsu.edu.ph', 'gender' => 'Male', 'birthdate' => '1990-01-01',
        ]])]);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Profile')
                ->where('source', 'live')
                ->where('hris', [
                    'id' => 123, 'fullname' => 'JUAN SANTOS DELA CRUZ', 'campus' => 'CPSU Main', 'office' => 'REGISTRAR',
                    'account_status' => 'Active', 'org_email' => 'juan@cpsu.edu.ph', 'gender' => 'Male',
                ]));
    }

    public function test_profile_falls_back_to_the_saved_hris_copy_when_hris_is_down()
    {
        $user = $this->employee(['employee'], ['campus' => 'CPSU Main', 'office' => 'REGISTRAR']);
        $user->forceFill(['hris_employee_id' => 123])->save();
        Http::fake([self::HRIS_EMPLOYEE => Http::response(null, 503)]);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('source', 'saved')
                ->where('hris.fullname', $user->name)
                ->where('hris.office', 'REGISTRAR')
                ->where('hris.account_status', null)
                ->where('hris.gender', null));
    }

    public function test_accounts_not_linked_to_hris_have_no_profile_and_hris_is_not_called()
    {
        Http::fake();

        $this->actingAs($this->employee())->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('source', 'unlinked')->where('hris', null));

        Http::assertNothingSent();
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
