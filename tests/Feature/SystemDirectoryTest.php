<?php

namespace Tests\Feature;

use App\Models\UniversitySystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SystemDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private function system(array $attributes = []): UniversitySystem
    {
        static $n = 0;
        $n++;

        return UniversitySystem::create([
            'code' => "SYS{$n}",
            'name' => "System {$n}",
            'url' => "https://sys{$n}.example.test",
            ...$attributes,
        ]);
    }

    public function test_registered_but_unassigned_systems_are_hidden_and_cannot_be_launched()
    {
        $user = $this->employee();
        $open = $this->system(['access_type' => 'all_employees']);
        $restricted = $this->system(['access_type' => 'assigned']);

        $this->actingAs($user)->get(route('systems.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('systems/Index')
                ->has('systems', 1)
                ->where('systems.0.id', $open->id));

        $this->get(route('systems.launch', $restricted))->assertForbidden();
        $this->post(route('systems.favorite', $restricted))->assertForbidden();
    }

    public function test_assigned_user_can_launch_and_the_visit_is_recorded()
    {
        $user = $this->employee();
        $system = $this->system();
        $system->authorizedUsers()->attach($user->id);

        $this->actingAs($user)->get(route('systems.launch', $system))->assertRedirect($system->url);
        $this->get(route('systems.launch', $system));

        $this->assertDatabaseHas('user_recent_systems', ['user_id' => $user->id, 'system_id' => $system->id, 'access_count' => 2]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'system.launched', 'subject_id' => $system->id]);
    }

    public function test_systems_under_maintenance_are_listed_but_not_launchable()
    {
        $user = $this->employee();
        $system = $this->system(['access_type' => 'all_employees', 'status' => 'maintenance']);

        $this->actingAs($user)->get(route('systems.launch', $system))->assertForbidden();
    }

    public function test_retired_and_hidden_systems_are_not_listed()
    {
        $user = $this->employee();
        $this->system(['access_type' => 'all_employees', 'status' => 'retired']);
        $this->system(['access_type' => 'all_employees', 'is_visible' => false]);

        $this->actingAs($user)->get(route('systems.index'))
            ->assertInertia(fn (Assert $page) => $page->has('systems', 0));
    }

    public function test_favorites_toggle()
    {
        $user = $this->employee();
        $system = $this->system(['access_type' => 'all_employees']);

        $this->actingAs($user)->post(route('systems.favorite', $system));
        $this->assertTrue($user->favoriteSystems()->whereKey($system->id)->exists());

        $this->post(route('systems.favorite', $system));
        $this->assertFalse($user->favoriteSystems()->whereKey($system->id)->exists());
    }

    public function test_favorites_filter_lists_only_starred_systems()
    {
        $user = $this->employee();
        $starred = $this->system(['access_type' => 'all_employees']);
        $this->system(['access_type' => 'all_employees']);
        $this->actingAs($user)->post(route('systems.favorite', $starred));

        $this->get(route('systems.index', ['favorites' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('systems', 1)
                ->where('systems.0.id', $starred->id));
    }

    public function test_directory_cards_do_not_expose_the_target_url()
    {
        $user = $this->employee();
        $this->system(['access_type' => 'all_employees']);

        $this->actingAs($user)->get(route('systems.index'))
            ->assertInertia(fn (Assert $page) => $page->missing('systems.0.url'));
    }

    public function test_cpsu_one_sign_in_systems_open_in_the_in_app_viewer()
    {
        $user = $this->employee();
        $inApp = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one']);
        $plain = $this->system(['access_type' => 'all_employees']);
        $hidden = $this->system(['access_type' => 'assigned', 'integration_method' => 'cpsu_one']);

        $this->actingAs($user)->get(route('systems.view', $inApp))
            ->assertInertia(fn (Assert $page) => $page->component('systems/View')
                ->where('system.id', $inApp->id)
                ->missing('system.url'));
        // Google-login systems cannot sign in inside a frame: straight to the launch route.
        $this->get(route('systems.view', $plain))->assertRedirect(route('systems.launch', $plain));
        $this->get(route('systems.view', $hidden))->assertForbidden();
    }

    public function test_cpsu_one_sign_in_launch_is_signed_with_the_systems_own_secret()
    {
        $secret = str_repeat('a', 64);
        $user = $this->employee();
        $user->update(['email' => 'Juan@CPSU.test']);
        $system = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'url' => 'https://hris.test/']);
        config(['cpsu.system_sso_secrets' => [$system->code => $secret]]);

        $location = $this->actingAs($user)->get(route('systems.launch', $system))->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith('https://hris.test/?', $location);
        $this->assertSame('juan@cpsu.test', $q['email']);
        $this->assertEqualsWithDelta(now()->timestamp, (int) $q['timestamp'], 5);
        // Exactly what the receiving system's sso.cpsu-one route recomputes.
        $this->assertTrue(hash_equals(hash_hmac('sha256', "juan@cpsu.test|{$q['timestamp']}", $secret), $q['sso_token']));
        $this->assertDatabaseHas('activity_logs', ['action' => 'system.launched', 'subject_id' => $system->id]);
        $this->assertStringNotContainsString($q['sso_token'], json_encode(\DB::table('activity_logs')->get()));
    }

    public function test_plain_links_and_cpsu_one_sign_in_without_a_secret_are_not_signed()
    {
        $user = $this->employee();
        $link = $this->system(['access_type' => 'all_employees']);
        $unconfigured = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one']);
        config(['cpsu.system_sso_secrets' => [$link->code => str_repeat('a', 64)]]);

        $this->actingAs($user)->get(route('systems.launch', $link))->assertRedirect($link->url);
        $this->get(route('systems.launch', $unconfigured))->assertRedirect($unconfigured->url);
    }

    public function test_system_sso_secrets_are_read_from_env_and_short_ones_ignored()
    {
        $value = ' hris='.str_repeat('b', 64).'=,DOCTRACK=short,BROKEN';
        $_ENV['CPSU_SYSTEM_SSO_SECRETS'] = $_SERVER['CPSU_SYSTEM_SSO_SECRETS'] = $value;
        $config = require config_path('cpsu.php');
        $_ENV['CPSU_SYSTEM_SSO_SECRETS'] = $_SERVER['CPSU_SYSTEM_SSO_SECRETS'] = '';

        $this->assertSame(['HRIS' => str_repeat('b', 64).'='], $config['system_sso_secrets']);
    }
}
