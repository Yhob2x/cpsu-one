<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private const HRIS = 'https://hris.test/api/v1/employees/check-email';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cpsu.sso.enabled' => true,
            'cpsu.institutional_email_domain' => 'cpsu.test',
            'services.hris.url' => 'https://hris.test/api',
            'services.hris.token' => 'test-token',
        ]);
    }

    private function googleReturns(string $email, bool $verified = true): void
    {
        $google = (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['email' => $email]);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function hrisAllows(int $id = 123, string $fullname = 'JUAN SANTOS DELA CRUZ'): void
    {
        Http::fake([self::HRIS => Http::response(['allowed' => true, 'reason' => null, 'data' => [
            'id' => $id, 'fullname' => $fullname, 'campus' => 'CPSU Main', 'office' => 'REGISTRAR',
            'account_status' => 'Active', 'org_email' => 'juan@cpsu.test', 'gender' => 'Male',
        ]])]);
    }

    public function test_sign_in_refreshes_campus_and_office_from_hris()
    {
        $user = User::factory()->create(['email' => 'juan@cpsu.test', 'hris_employee_id' => 123]);
        $user->employeeProfile()->create(['employee_number' => 'HRIS-123', 'campus' => 'Old Campus']);
        $this->hrisAllows();
        $this->googleReturns('juan@cpsu.test');

        $this->get(route('google.callback'))->assertRedirect(route('dashboard'));

        $profile = $user->employeeProfile->fresh();
        $this->assertSame('CPSU Main', $profile->campus);
        $this->assertSame('REGISTRAR', $profile->office);
    }

    public function test_preprovisioned_employee_signs_in_and_is_linked_by_hris_id()
    {
        $user = User::factory()->create(['email' => 'juan@cpsu.test', 'name' => 'Old Name']);
        $this->hrisAllows();
        $this->googleReturns('Juan@CPSU.test');

        $this->get(route('google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'hris_employee_id' => 123, 'name' => 'JUAN SANTOS DELA CRUZ']);
        $this->assertDatabaseHas('login_logs', ['event' => 'login', 'user_id' => $user->id]);
        Http::assertSent(fn ($request) => $request->url() === self::HRIS
            && $request->method() === 'POST'
            && $request['org_email'] === 'juan@cpsu.test'
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_linked_user_is_found_by_hris_id_not_duplicated_and_keeps_role()
    {
        $role = Role::firstOrCreate(['slug' => 'faculty'], ['name' => 'Faculty']);
        $user = User::factory()->create(['email' => 'juan@cpsu.test', 'hris_employee_id' => 123]);
        $user->roles()->attach($role);
        $this->hrisAllows();
        $this->googleReturns('juan@cpsu.test');

        $this->get(route('google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::where('hris_employee_id', 123)->count());
        $this->assertSame(['faculty'], $user->fresh()->roles->pluck('slug')->all());
    }

    public function test_hris_refusals_are_refused_with_their_message_and_create_no_user()
    {
        $messages = [
            'not_found' => 'Your email is not registered in HRIS. Please contact HR.',
            'suspended' => 'Your HRIS account is suspended. Please contact HR.',
            'duplicate_email' => 'Your email is on more than one HRIS record. Please contact HR.',
        ];

        $reason = null;
        Http::fake([self::HRIS => function () use (&$reason) {
            return Http::response(['allowed' => false, 'reason' => $reason, 'data' => null]);
        }]);

        foreach ($messages as $reason => $message) {
            $this->googleReturns('stranger@cpsu.test');

            $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors(['email' => $message]);

            $this->assertGuest();
            $this->assertDatabaseMissing('users', ['email' => 'stranger@cpsu.test']);
        }
    }

    public function test_hris_refusal_blocks_even_an_existing_account()
    {
        User::factory()->create(['email' => 'juan@cpsu.test']);
        Http::fake([self::HRIS => Http::response(['allowed' => false, 'reason' => 'suspended', 'data' => null])]);
        $this->googleReturns('juan@cpsu.test');

        $this->get(route('google.callback'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_hris_error_or_unreachable_is_refused()
    {
        User::factory()->create(['email' => 'juan@cpsu.test']);
        $unavailable = 'HRIS cannot be reached right now. Please try again.';

        $response = null;
        Http::fake([self::HRIS => function () use (&$response) {
            return $response();
        }]);

        foreach ([
            fn () => Http::response(['message' => 'Unauthenticated.'], 401),
            fn () => Http::response('', 500),
            fn () => throw new ConnectionException('timed out'),
        ] as $response) {
            $this->googleReturns('juan@cpsu.test');

            $this->get(route('google.callback'))->assertSessionHasErrors(['email' => $unavailable]);
            $this->assertSame(['type' => 'error', 'message' => $unavailable], session('inertia.flash_data.toast')); // shown as a toast on /login
            $this->assertGuest();
        }
    }

    public function test_allowed_employee_without_an_account_gets_one_with_the_employee_role()
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->hrisAllows();
        $this->googleReturns('juan@cpsu.test');

        $this->get(route('google.callback'))->assertRedirect(route('dashboard'));

        $user = User::where('email', 'juan@cpsu.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(123, (int) $user->hris_employee_id);
        $this->assertSame('JUAN SANTOS DELA CRUZ', $user->name);
        $this->assertSame(['employee'], $user->roleSlugs());
        $this->assertSame('HRIS-123', $user->employeeProfile->employee_number);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.created_from_hris', 'subject_id' => $user->id]);
    }

    public function test_email_linked_to_a_different_hris_id_is_refused()
    {
        User::factory()->create(['email' => 'juan@cpsu.test', 'hris_employee_id' => 999]);
        $this->hrisAllows(123);
        $this->googleReturns('juan@cpsu.test');

        $this->get(route('google.callback'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['hris_employee_id' => 123]);
    }

    public function test_other_domains_unverified_emails_and_inactive_accounts_are_refused()
    {
        $this->hrisAllows();
        User::factory()->create(['email' => 'juan@gmail.com']);
        User::factory()->create(['email' => 'off@cpsu.test', 'status' => 'inactive']);
        User::factory()->create(['email' => 'unverified@cpsu.test']);

        foreach ([['juan@gmail.com', true], ['off@cpsu.test', true], ['unverified@cpsu.test', false]] as [$email, $verified]) {
            $this->googleReturns($email, $verified);
            $this->get(route('google.callback'))->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_google_routes_are_hidden_when_disabled()
    {
        config(['cpsu.sso.enabled' => false]);

        $this->get(route('google.redirect'))->assertNotFound();
        $this->get(route('google.callback'))->assertNotFound();
    }
}
