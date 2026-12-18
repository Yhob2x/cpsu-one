<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\UniversitySystem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'status' => 'active',
            'role_ids' => [Role::where('slug', 'employee')->value('id')],
            ...$overrides,
        ];
    }

    public function test_admin_changes_the_teams_account_and_the_old_connection_is_dropped()
    {
        $this->actingAs($this->employee([Role::SUPER_ADMIN]));
        $target = $this->employee();
        $target->forceFill(['microsoft_email' => 'old@cpsu.test', 'microsoft_token' => ['access_token' => 'a', 'refresh_token' => 'r', 'expires_at' => 0, 'ms_user_id' => 'x']])->save();
        User::factory()->create(['microsoft_email' => 'taken@cpsu.test']);

        $this->put("/admin/users/{$target->id}", $this->payload(['microsoft_email' => 'taken@cpsu.test']))
            ->assertSessionHasErrors('microsoft_email');

        $this->put("/admin/users/{$target->id}", $this->payload(['microsoft_email' => 'New@cpsu.test']))->assertRedirect();
        $this->assertSame('new@cpsu.test', $target->fresh()->microsoft_email);
        $this->assertNull($target->fresh()->microsoft_token);

        // Saving without the field (older form) keeps it.
        $this->put("/admin/users/{$target->id}", $this->payload())->assertRedirect();
        $this->assertSame('new@cpsu.test', $target->fresh()->microsoft_email);
    }

    public function test_regular_employees_cannot_reach_any_admin_page()
    {
        $this->actingAs($this->employee());

        foreach (['/admin/users', '/admin/systems', '/admin/announcements', '/admin/audit-logs'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_office_admin_only_reaches_announcement_management()
    {
        $this->actingAs($this->employee(['employee', 'office-admin']));

        $this->get('/admin/announcements')->assertOk();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/audit-logs')->assertForbidden();
    }

    public function test_roles_page_lists_only_people_with_admin_roles()
    {
        $admin = $this->employee(['employee', 'system-admin']);
        $this->employee(); // plain employee: not listed

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertInertia(fn ($page) => $page
            ->component('admin/users/Index')
            ->has('accounts', 1)
            ->where('accounts.0.id', $admin->id));
    }

    public function test_find_by_email_opens_the_account_or_explains_why_not()
    {
        $this->actingAs($this->employee(['employee', 'system-admin']));
        $person = $this->employee();

        $this->post('/admin/users/find', ['email' => strtoupper($person->email)])
            ->assertRedirect("/admin/users/{$person->id}/edit");
        $this->post('/admin/users/find', ['email' => 'nobody@cpsu.test'])->assertSessionHasErrors('email');
    }

    public function test_employees_and_offices_can_no_longer_be_created_here()
    {
        $this->actingAs($this->employee([Role::SUPER_ADMIN]));

        $this->post('/admin/users', [])->assertMethodNotAllowed();
        $this->get('/admin/users/create')->assertMethodNotAllowed(); // only users/{user} PUT matches
        $this->get('/admin/organization')->assertNotFound();
    }

    public function test_admins_cannot_grant_super_admin_or_edit_a_super_admin()
    {
        $admin = $this->employee(['employee', 'system-admin']);
        $superAdmin = $this->employee([Role::SUPER_ADMIN]);

        $target = $this->employee();

        $this->actingAs($admin)
            ->put("/admin/users/{$target->id}", $this->payload(['role_ids' => [Role::where('slug', Role::SUPER_ADMIN)->value('id')]]))
            ->assertSessionHasErrors('role_ids');
        $this->assertFalse($target->fresh()->isSuperAdmin());

        $this->put("/admin/users/{$superAdmin->id}", $this->payload([
            'email' => $superAdmin->email, 'employee_number' => 'T-'.$superAdmin->id, 'status' => 'inactive',
        ]))->assertSessionHasErrors('role_ids');
        $this->assertSame('active', $superAdmin->fresh()->status);
    }

    public function test_admins_cannot_deactivate_themselves_and_role_changes_are_audited()
    {
        $admin = $this->employee(['employee', 'system-admin']);
        $target = $this->employee(['employee']);
        $faculty = Role::where('slug', 'faculty')->value('id');

        $this->actingAs($admin)
            ->put("/admin/users/{$admin->id}", $this->payload([
                'email' => $admin->email, 'employee_number' => 'T-'.$admin->id, 'status' => 'inactive',
            ]))
            ->assertSessionHasErrors('status');

        $this->put("/admin/users/{$target->id}", $this->payload([
            'email' => $target->email, 'employee_number' => 'T-'.$target->id, 'status' => 'inactive',
            'role_ids' => [Role::where('slug', 'employee')->value('id'), $faculty],
        ]))->assertSessionHasNoErrors();

        $this->assertSame('inactive', $target->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.roles_changed', 'subject_id' => $target->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.deactivated', 'subject_id' => $target->id]);
    }

    public function test_system_access_grant_and_revoke_are_audited()
    {
        $admin = $this->employee(['employee', 'system-admin']);
        $employee = $this->employee();

        $this->actingAs($admin)->post('/admin/systems', [
            'code' => 'HRIS', 'name' => 'HRIS', 'url' => 'https://hris.example.test',
            'access_type' => 'assigned', 'status' => 'active', 'integration_method' => 'link',
            'is_visible' => true, 'category' => 'Human Resources',
        ])->assertSessionHasNoErrors();

        $systemId = UniversitySystem::where('code', 'HRIS')->value('id');

        $this->post("/admin/systems/{$systemId}/access", ['email' => $employee->email])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('system_access', ['system_id' => $systemId, 'user_id' => $employee->id, 'granted_by' => $admin->id]);

        $this->delete("/admin/systems/{$systemId}/access/{$employee->id}");
        $this->assertDatabaseMissing('system_access', ['system_id' => $systemId, 'user_id' => $employee->id]);

        $this->assertDatabaseHas('activity_logs', ['action' => 'system.access_granted', 'subject_id' => $systemId]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'system.access_revoked', 'subject_id' => $systemId]);
    }

    public function test_system_urls_must_be_http_or_https()
    {
        $this->actingAs($this->employee(['system-admin']))->post('/admin/systems', [
            'code' => 'BAD', 'name' => 'Bad', 'url' => 'javascript:alert(1)',
            'access_type' => 'assigned', 'status' => 'active', 'integration_method' => 'link',
        ])->assertSessionHasErrors('url');
    }

    public function test_super_admin_sees_every_admin_area()
    {
        $this->actingAs($this->employee([Role::SUPER_ADMIN]));

        foreach (['/admin/users', '/admin/systems', '/admin/announcements', '/admin/audit-logs'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
