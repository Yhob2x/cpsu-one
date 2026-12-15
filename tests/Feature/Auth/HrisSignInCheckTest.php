<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Password sign-in asks HRIS in real time for accounts linked to an HRIS employee. */
class HrisSignInCheckTest extends TestCase
{
    use RefreshDatabase;

    private const CHECK = 'hris.test/api/v1/employees/check-email';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.hris.url' => 'https://hris.test/api', 'services.hris.token' => 'secret', 'cpsu.auth.local_login_enabled' => true]);
    }

    private function linked(): User
    {
        return User::factory()->create(['email' => 'juan@cpsu.test', 'hris_employee_id' => 123]);
    }

    private function signIn(User $user)
    {
        return $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    }

    public function test_a_suspended_employee_is_refused_and_deactivated_at_once()
    {
        $user = $this->linked();
        Http::fake([self::CHECK => Http::response(['allowed' => false, 'reason' => 'suspended', 'data' => null])]);

        $this->signIn($user)->assertSessionHasErrors(['email' => 'Your HRIS account is suspended. Please contact HR.']);

        $this->assertGuest();
        $this->assertFalse($user->fresh()->isActive());
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.hris_suspended', 'subject_id' => $user->id]);
        Http::assertSent(fn ($r) => $r['org_email'] === 'juan@cpsu.test');
    }

    public function test_an_active_employee_signs_in()
    {
        $user = $this->linked();
        Http::fake([self::CHECK => Http::response(['allowed' => true, 'reason' => null, 'data' => ['id' => 123]])]);

        $this->signIn($user)->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_email_now_belonging_to_another_hris_employee_is_refused()
    {
        $user = $this->linked();
        Http::fake([self::CHECK => Http::response(['allowed' => true, 'reason' => null, 'data' => ['id' => 999]])]);

        $this->signIn($user)->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertTrue($user->fresh()->isActive());
    }

    public function test_when_hris_is_down_the_sign_in_is_refused_but_the_account_stays_active()
    {
        $user = $this->linked();
        Http::fake([self::CHECK => Http::response('down', 503)]);

        $this->signIn($user)->assertSessionHasErrors(['email' => 'HRIS cannot be reached right now. Please try again.']);

        $this->assertGuest();
        $this->assertTrue($user->fresh()->isActive());
    }

    public function test_accounts_not_linked_to_hris_are_not_checked()
    {
        $user = User::factory()->create();
        Http::fake();

        $this->signIn($user)->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
        Http::assertNothingSent();
    }
}
