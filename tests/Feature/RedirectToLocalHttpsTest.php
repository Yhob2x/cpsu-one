<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedirectToLocalHttpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_localhost_goes_to_the_local_https_address_only_when_configured_in_local()
    {
        config(['cpsu.local_url' => 'https://local.cpsu.edu.ph']);

        // Tests run as "testing": no redirect.
        $this->get('http://localhost/login')->assertOk();

        $this->app['env'] = 'local';
        $this->get('http://localhost/login?x=1')->assertRedirect('https://local.cpsu.edu.ph/login?x=1');
        $this->get('https://local.cpsu.edu.ph/login')->assertOk();

        config(['cpsu.local_url' => null]);
        $this->get('http://localhost/login')->assertOk();
    }
}
