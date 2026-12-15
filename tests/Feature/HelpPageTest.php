<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get(route('help'))->assertRedirect(route('login'));
    }

    public function test_employees_get_the_employee_guide_only()
    {
        config(['cpsu.support_contact' => 'MIS Office']);

        $this->actingAs($this->employee())
            ->get(route('help'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('help/Index')
                ->where('supportContact', 'MIS Office')
                ->where('html', fn (string $html) => str_contains($html, 'For every employee')
                    && ! str_contains($html, 'For administrators')
                    && ! str_contains($html, 'Not available yet')));
    }

    public function test_administrators_also_get_the_administration_guide()
    {
        $this->actingAs($this->employee(['employee', 'office-admin']))
            ->get(route('help'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('html', fn (string $html) => str_contains($html, 'For every employee')
                    && str_contains($html, 'For administrators')));
    }
}
