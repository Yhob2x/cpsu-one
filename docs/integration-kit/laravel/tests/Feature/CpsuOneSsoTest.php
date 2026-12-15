<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CpsuOneSsoTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.cpsu_one.secret' => $this->secret, 'services.cpsu_one.frame_ancestors' => 'https://one.cpsu.edu.ph']);
    }

    private function link(string $email, ?int $time = null, ?string $secret = null): array
    {
        $time ??= now()->timestamp;

        return ['email' => $email, 'timestamp' => $time,
            'sso_token' => hash_hmac('sha256', strtolower($email).'|'.$time, $secret ?? $this->secret)];
    }

    public function test_a_signed_link_logs_the_employee_in_once()
    {
        $user = User::factory()->create(['email' => 'juan@cpsu.edu.ph']);
        $link = $this->link('Juan@cpsu.edu.ph');

        $this->get(route('cpsu-one-sso', $link))->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('login')); // replay refused
        $this->assertGuest();
    }

    public function test_bad_expired_or_unknown_links_are_refused()
    {
        User::factory()->create(['email' => 'juan@cpsu.edu.ph']);

        foreach ([
            $this->link('juan@cpsu.edu.ph', secret: str_repeat('x', 64)), // wrong secret
            $this->link('juan@cpsu.edu.ph', now()->timestamp - 300),     // expired
            $this->link('nobody@cpsu.edu.ph'),                            // not registered
        ] as $link) {
            $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_login_page_forwards_signed_links_and_cpsu_one_may_frame_pages()
    {
        $link = $this->link('juan@cpsu.edu.ph');

        $this->get(route('login', $link))->assertRedirect(route('cpsu-one-sso', $link));
        $this->get(route('login'))->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph");
    }
}
