<?php

namespace Tests\Feature\Auth;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled()
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@example.com'])->assertNotFound();
    }

    public function test_inactive_accounts_cannot_log_in()
    {
        $user = User::factory()->create(['status' => 'inactive']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_local_login_can_be_switched_off()
    {
        config(['cpsu.auth.local_login_enabled' => false]);
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_successful_and_failed_logins_are_recorded_without_passwords()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->assertDatabaseHas('login_logs', ['event' => 'failed', 'email' => $user->email]);
        $this->assertDatabaseHas('login_logs', ['event' => 'login', 'user_id' => $user->id]);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertStringNotContainsString('wrong-password', LoginLog::all()->toJson());
    }

    public function test_deactivated_user_is_signed_out_on_next_request()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->update(['status' => 'inactive']);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
