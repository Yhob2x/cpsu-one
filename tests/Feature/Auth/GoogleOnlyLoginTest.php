<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Employees sign in with Google only; the password form is break-glass for administrators. */
class GoogleOnlyLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_offers_only_google_when_google_is_configured()
    {
        config(['cpsu.sso.enabled' => true, 'cpsu.institutional_email_domain' => 'cpsu.edu.ph']);

        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('googleLogin', true)
            ->where('passwordLogin', false)
            ->missing('demoAccounts'));

        $this->get(route('login', ['password' => 1]))
            ->assertInertia(fn (Assert $page) => $page->where('passwordLogin', true));
    }

    public function test_password_form_is_shown_when_google_is_not_configured()
    {
        config(['cpsu.sso.enabled' => false]);

        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->where('googleLogin', false)
            ->where('passwordLogin', true));
    }

    public function test_make_super_admin_grants_the_role_to_an_existing_account()
    {
        $user = $this->employee();

        $this->artisan('cpsu:make-super-admin', ['email' => strtoupper($user->email)])->assertSuccessful();
        $this->assertTrue($user->fresh()->isSuperAdmin());

        $this->artisan('cpsu:make-super-admin', ['email' => 'nobody@cpsu.edu.ph'])->assertFailed();
    }
}
