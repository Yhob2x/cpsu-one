<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HrisSyncTest extends TestCase
{
    use RefreshDatabase;

    private const LIST = 'hris.test/api/v1/employees/list';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.hris.url' => 'https://hris.test/api', 'services.hris.token' => 'secret']);
    }

    /** One HRIS employee record in the documented shape (docs/cpsu-hris-data.md). */
    private function hris(int $id, array $overrides = []): array
    {
        return ['id' => $id, 'fullname' => 'EMPLOYEE '.$id, 'campus' => null, 'office' => null,
            'account_status' => 'Active', 'org_email' => null, 'gender' => null, ...$overrides];
    }

    /** @param  array<int, array<int, array<string, mixed>>>  $pages */
    private function fakeList(array $pages): void
    {
        Http::fake([self::LIST => function ($request) use ($pages) {
            $page = (int) $request['page'];

            return Http::response(['data' => $pages[$page - 1], 'meta' => ['current_page' => $page, 'last_page' => count($pages)]]);
        }]);
    }

    public function test_it_updates_linked_accounts_and_links_by_unique_email()
    {
        $linked = $this->employee();
        $linked->update(['hris_employee_id' => 10]);
        $unlinked = $this->employee();

        $this->fakeList([
            [$this->hris(10, ['fullname' => 'JUAN DELA CRUZ', 'campus' => 'cpsu main', 'office' => 'REGISTRAR']),
                $this->hris(20, ['org_email' => strtoupper($unlinked->email)])],
            [$this->hris(99), ['fullname' => 'no id']],
        ]);

        $this->artisan('hris:sync')->assertSuccessful();

        $linked->refresh();
        $this->assertSame('JUAN DELA CRUZ', $linked->name);
        $this->assertSame('cpsu main', $linked->employeeProfile->campus);
        $this->assertSame('REGISTRAR', $linked->employeeProfile->office);
        $this->assertSame(20, (int) $unlinked->fresh()->hris_employee_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.hris_synced', 'subject_id' => $linked->id]);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r->hasHeader('Authorization', 'Bearer secret') && $r['per_page'] === 100);
        Http::assertSentCount(2);
    }

    public function test_a_shared_email_never_links_an_account()
    {
        $user = $this->employee();
        $this->fakeList([[$this->hris(1, ['org_email' => $user->email]), $this->hris(2, ['org_email' => $user->email])]]);

        $this->artisan('hris:sync')->assertSuccessful();

        $this->assertNull($user->fresh()->hris_employee_id);
    }

    public function test_a_suspended_employee_is_deactivated_and_can_no_longer_sign_in()
    {
        $user = $this->employee();
        $user->update(['hris_employee_id' => 7]);
        $this->fakeList([[$this->hris(7, ['account_status' => 'Suspended'])]]);

        $this->artisan('hris:sync')->assertSuccessful();

        $this->assertFalse($user->fresh()->isActive());
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.hris_suspended', 'subject_id' => $user->id]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_a_suspended_employee_already_signed_in_is_signed_out()
    {
        $user = $this->employee();
        $user->update(['hris_employee_id' => 7]);
        $this->fakeList([[$this->hris(7, ['account_status' => 'Suspended'])]]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->artisan('hris:sync')->assertSuccessful();

        $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect();
    }

    public function test_active_in_hris_never_reactivates_an_account()
    {
        $user = $this->employee();
        $user->update(['hris_employee_id' => 7, 'status' => 'inactive']);
        $this->fakeList([[$this->hris(7)]]);

        $this->artisan('hris:sync')->assertSuccessful();

        $this->assertFalse($user->fresh()->isActive());
    }

    public function test_dry_run_changes_nothing()
    {
        $user = $this->employee();
        $user->update(['hris_employee_id' => 7]);
        $this->fakeList([[$this->hris(7, ['account_status' => 'Suspended'])]]);

        $this->artisan('hris:sync --dry-run')->assertSuccessful();

        $this->assertTrue($user->fresh()->isActive());
        $this->assertDatabaseMissing('activity_logs', ['action' => 'user.hris_suspended']);
    }

    public function test_an_upstream_failure_fails_cleanly_and_saves_nothing()
    {
        $user = $this->employee();
        $user->update(['hris_employee_id' => 7]);
        Http::fake([self::LIST => Http::sequence()
            ->push(['data' => [$this->hris(7, ['account_status' => 'Suspended'])], 'meta' => ['last_page' => 2]])
            ->push('down', 503)->push('down', 503)->push('down', 503)]);

        $this->artisan('hris:sync')->assertFailed();

        $this->assertTrue($user->fresh()->isActive());
    }

    public function test_ping_reports_reachability_without_reading_employees()
    {
        Http::fake(['hris.test/api/v1/employees/check-email' => Http::response(['allowed' => false, 'reason' => 'not_found', 'data' => null])]);

        $this->artisan('hris:sync --ping')->expectsOutput('HRIS is reachable.')->assertSuccessful();
    }

    public function test_a_bad_token_fails_the_ping()
    {
        Http::fake(['*' => Http::response(['message' => 'Unauthenticated.'], 401)]);

        $this->artisan('hris:sync --ping')->assertFailed();
    }

    public function test_the_sync_is_scheduled()
    {
        $this->artisan('schedule:list')->expectsOutputToContain('hris:sync')->assertSuccessful();
    }
}
