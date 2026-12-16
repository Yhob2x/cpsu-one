<?php

namespace Tests\Feature;

use App\Models\UniversitySystem;
use App\Support\SsoSigner;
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

    public function test_search_tolerates_typos_and_ranks_the_best_match_first()
    {
        $user = $this->employee();
        $hris = $this->system(['access_type' => 'all_employees', 'code' => 'HRIS', 'name' => 'Human Resource Information System']);
        $doc = $this->system(['access_type' => 'all_employees', 'code' => 'DOCTRACK', 'name' => 'Document Tracking System', 'description' => 'Tracks human resource memos']);
        $this->system(['access_type' => 'all_employees', 'code' => 'PROC', 'name' => 'Procurement']);

        $ids = fn (string $search) => collect($this->actingAs($user)->get(route('systems.index', ['search' => $search]))
            ->viewData('page')['props']['systems'])->pluck('id')->all();

        $this->assertSame([$hris->id], $ids('hirs'));                    // swapped letters
        $this->assertSame([$doc->id], $ids('dts'));                      // acronym of "Document Tracking System"
        $this->assertSame([$hris->id], $ids('hr'));                      // acronym prefix
        $this->assertSame([$hris->id, $doc->id], $ids('humen resorce')); // typos; name hit ranks above description hit
        $this->assertSame([$doc->id], $ids('docuemnt'));
        $this->assertSame([$doc->id], $ids('doc-track'));
        $this->assertSame([], $ids('xyz'));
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

    /** A key pair made for the test, removed afterwards. */
    private function makeSigningKey(): string
    {
        config(['cpsu.sso_private_key_path' => storage_path('framework/testing/sso-'.uniqid().'.pem')]);
        $public = SsoSigner::generate();
        $this->beforeApplicationDestroyed(fn () => @unlink(SsoSigner::path()));

        return (string) base64_decode($public); // PEM, as systems store it
    }

    /** @return array<string, string> */
    private function launchQuery(UniversitySystem $system, string $extra = ''): array
    {
        $response = $this->get(route('systems.launch', $system).$extra);
        $response->assertRedirect();
        parse_str((string) parse_url((string) $response->headers->get('Location'), PHP_URL_QUERY), $q);

        return $q;
    }

    /** Exactly the check the connected system runs. */
    private function systemAccepts(string $publicPem, string $email, string $timestamp, string $aud, string $sig): bool
    {
        return openssl_verify("{$email}|{$timestamp}|{$aud}", (string) base64_decode(strtr($sig, '-_', '+/')), $publicPem, OPENSSL_ALGO_SHA256) === 1;
    }

    public function test_public_key_systems_get_fresh_signed_links_and_secret_systems_keep_the_old_ones()
    {
        $pem = $this->makeSigningKey();
        $user = $this->employee();
        $user->update(['email' => 'Juan.Dela@CPSU.test']);
        $snow = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'code' => 'snowticketing', 'url' => 'https://system.cpsu.edu.ph/snowticketing']);
        $doctrack = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'code' => 'doctrack']);
        $doctrack->forceFill(['sso_secret' => str_repeat('a', 64)])->save();
        $this->travelTo(now()->startOfMinute());

        $this->actingAs($user);
        $this->get(route('systems.launch', $snow))->assertHeader('Cache-Control', 'no-store, private');
        $q = $this->launchQuery($snow);

        // 1-4: exactly these parameters, lowercase email, aud in uppercase, current time in seconds, valid signature.
        $this->assertSame(['email', 'timestamp', 'aud', 'cpsu_sig'], array_keys($q));
        $this->assertSame('juan.dela@cpsu.test', $q['email']);
        $this->assertSame('SNOWTICKETING', $q['aud']);
        $this->assertSame((string) now()->timestamp, $q['timestamp']);
        $this->assertStringNotContainsString('=', $q['cpsu_sig']);
        $this->assertTrue($this->systemAccepts($pem, $q['email'], $q['timestamp'], 'SNOWTICKETING', $q['cpsu_sig']));

        // 5: any change to the signed values fails the system's check.
        $this->assertFalse($this->systemAccepts($pem, 'pedro@cpsu.test', $q['timestamp'], 'SNOWTICKETING', $q['cpsu_sig']));
        $this->assertFalse($this->systemAccepts($pem, $q['email'], (string) ($q['timestamp'] + 1), 'SNOWTICKETING', $q['cpsu_sig']));
        $this->assertFalse($this->systemAccepts($pem, $q['email'], $q['timestamp'], 'DOCTRACK', $q['cpsu_sig']));

        // 4: opening it again later builds a new link.
        $this->travel(5)->seconds();
        $again = $this->launchQuery($snow);
        $this->assertSame((string) now()->timestamp, $again['timestamp']);
        $this->assertNotSame($q['cpsu_sig'], $again['cpsu_sig']);

        // 6: the email always comes from the session, never from the request.
        $this->assertSame('juan.dela@cpsu.test', $this->launchQuery($snow, '?email=boss%40cpsu.test')['email']);

        // 8: a system that still has a shared secret keeps its old link.
        $old = $this->launchQuery($doctrack);
        $this->assertSame(['email', 'timestamp', 'sso_token'], array_keys($old));
    }

    public function test_guests_get_no_link_and_the_public_key_is_served_without_login()
    {
        $pem = $this->makeSigningKey();
        $snow = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'code' => 'snowticketing']);

        // 6: no session, no link.
        $this->get(route('systems.launch', $snow))->assertRedirect(route('login'));

        // 7: public, no redirect, PEM text, and it matches the private key CPSU ONE signs with.
        $served = $this->get('/sso/public-key.pem')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();
        $this->assertStringStartsWith('-----BEGIN PUBLIC KEY-----', (string) $served);
        $this->assertSame($pem, $served);
        $this->assertTrue($this->systemAccepts((string) $served, 'a@cpsu.test', '1', 'SNOWTICKETING', SsoSigner::sign('a@cpsu.test|1|SNOWTICKETING')));
    }

    public function test_admins_can_remove_a_saved_secret_to_switch_a_system_to_the_public_key()
    {
        $this->makeSigningKey();
        config(['cpsu.system_sso_secrets' => []]);
        $system = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'code' => 'snowticketing']);
        $system->forceFill(['sso_secret' => str_repeat('b', 64)])->save();
        $employee = $this->employee();

        $this->actingAs($employee)->delete(route('admin.systems.sso-secret.remove', $system))->assertForbidden();
        $this->assertArrayHasKey('sso_token', $this->launchQuery($system));

        $this->actingAs($this->employee(['employee', 'system-admin']))
            ->delete(route('admin.systems.sso-secret.remove', $system))->assertRedirect();
        $this->assertNull($system->fresh()->sso_secret);
        $this->assertDatabaseHas('activity_logs', ['action' => 'system.sso_secret_removed', 'subject_id' => $system->id]);

        $this->actingAs($employee);
        $this->assertSame(['email', 'timestamp', 'aud', 'cpsu_sig'], array_keys($this->launchQuery($system)));
    }

    public function test_card_previews_load_the_plain_page_without_a_sign_in_link_or_a_launch_record()
    {
        config(['cpsu.system_sso_secrets' => []]);
        $user = $this->employee();
        $inApp = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'url' => 'https://hris.test/']);
        $plain = $this->system(['access_type' => 'all_employees']);
        $hidden = $this->system(['access_type' => 'assigned', 'integration_method' => 'cpsu_one']);

        $this->actingAs($user)->get(route('systems.preview', $inApp))->assertRedirect('https://hris.test/'); // exactly the URL: no email, no signature
        $this->assertDatabaseMissing('activity_logs', ['action' => 'system.launched']);
        $this->get(route('systems.preview', $plain))->assertNotFound();
        $this->get(route('systems.preview', $hidden))->assertForbidden();
    }

    public function test_cpsu_one_sign_in_launch_is_signed_with_the_systems_own_secret()
    {
        $secret = str_repeat('a', 64);
        $user = $this->employee();
        $user->update(['email' => 'Juan@CPSU.test']);
        $system = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'url' => 'https://hris.test/']);
        $system->forceFill(['sso_secret' => $secret])->save();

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

    public function test_plain_links_and_cpsu_one_sign_in_without_a_secret_or_key_are_not_signed()
    {
        config(['cpsu.sso_private_key_path' => storage_path('framework/testing/no-such-key.pem')]); // ignore a real local key
        $user = $this->employee();
        $link = $this->system(['access_type' => 'all_employees']);
        $unconfigured = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one']);
        $link->forceFill(['sso_secret' => str_repeat('a', 64)])->save();

        $this->actingAs($user)->get(route('systems.launch', $link))->assertRedirect($link->url);
        $this->get(route('systems.launch', $unconfigured))->assertRedirect($unconfigured->url);
    }

    public function test_admin_generates_an_sso_secret_that_is_shown_once_stored_encrypted_and_signs_launches()
    {
        $admin = $this->employee(['employee', 'system-admin']);
        $system = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'url' => 'https://fdt.test/']);
        config(['cpsu.system_sso_secrets' => []]);

        $this->actingAs($admin)->post(route('admin.systems.sso-secret', $system))->assertRedirect();
        $secret = $system->fresh()->sso_secret;

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $secret);
        $this->assertStringNotContainsString($secret, (string) \DB::table('systems')->whereKey($system->id)->value('sso_secret')); // encrypted at rest
        $this->assertStringNotContainsString($secret, json_encode(\DB::table('activity_logs')->get()));
        $this->assertDatabaseHas('activity_logs', ['action' => 'system.sso_secret_generated', 'subject_id' => $system->id]);

        // The edit page says a secret exists but never sends it.
        $this->get(route('admin.systems.edit', $system))->assertInertia(fn (Assert $page) => $page
            ->where('system.has_sso_secret', true)
            ->missing('system.sso_secret'));

        $location = $this->get(route('systems.launch', $system))->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $q);
        $this->assertTrue(hash_equals(hash_hmac('sha256', strtolower($admin->email)."|{$q['timestamp']}", $secret), $q['sso_token']));
    }

    public function test_without_a_shared_secret_launches_are_signed_with_cpsu_ones_key_and_verify_with_the_public_key()
    {
        config(['cpsu.sso_private_key_path' => storage_path('framework/testing/sso-'.uniqid().'.pem'), 'cpsu.system_sso_secrets' => []]);
        $public = SsoSigner::generate();
        $user = $this->employee();
        $system = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'url' => 'https://fdt.test/sign-in', 'code' => 'fdt']);

        $location = $this->actingAs($user)->get(route('systems.launch', $system))->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $q);

        // Exactly the check in docs/integration-kit/laravel/app/Http/Controllers/CpsuOneSsoController.php.
        $key = openssl_pkey_get_public((string) base64_decode($public));
        $signature = (string) base64_decode(strtr($q['cpsu_sig'], '-_', '+/'));
        $this->assertSame('FDT', $q['aud']);
        $this->assertSame(1, openssl_verify(strtolower($user->email)."|{$q['timestamp']}|FDT", $signature, $key, OPENSSL_ALGO_SHA256));
        $this->assertSame(0, openssl_verify(strtolower($user->email)."|{$q['timestamp']}|HRIS", $signature, $key, OPENSSL_ALGO_SHA256)); // useless on another system
        $this->assertArrayNotHasKey('sso_token', $q);

        // The admin page shows the public key, never the private one.
        $admin = $this->employee(['employee', 'system-admin']);
        $this->actingAs($admin)->get(route('admin.systems.edit', $system))->assertInertia(fn (Assert $page) => $page->where('ssoPublicKey', $public));

        // Systems fetch the same public key, without signing in; the private key is never served.
        auth()->logout();
        $served = $this->get(route('sso.public-key'))->assertOk()->getContent();
        $this->assertSame(base64_decode($public), $served);
        $this->assertStringNotContainsString('PRIVATE', (string) $served);

        @unlink(SsoSigner::path());
        $this->get(route('sso.public-key'))->assertNotFound();
    }

    public function test_employees_cannot_generate_sso_secrets()
    {
        $system = $this->system();

        $this->actingAs($this->employee())->post(route('admin.systems.sso-secret', $system))->assertForbidden();
        $this->assertNull($system->fresh()->sso_secret);
    }

    public function test_system_sso_secrets_are_read_from_env_and_short_ones_ignored()
    {
        $value = ' hris='.str_repeat('b', 64).'=,DOCTRACK=short,BROKEN';
        $_ENV['CPSU_SYSTEM_SSO_SECRETS'] = $_SERVER['CPSU_SYSTEM_SSO_SECRETS'] = $value;
        $config = require config_path('cpsu.php');
        $_ENV['CPSU_SYSTEM_SSO_SECRETS'] = $_SERVER['CPSU_SYSTEM_SSO_SECRETS'] = '';

        $this->assertSame(['HRIS' => str_repeat('b', 64).'='], $config['system_sso_secrets']);
    }

    public function test_systems_report_why_a_one_click_sign_in_failed_and_admins_see_the_explanation()
    {
        $this->makeSigningKey();
        $user = $this->employee();
        $snow = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'code' => 'snowticketing']);
        $other = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'code' => 'hris']);

        $sig = $this->actingAs($user)->launchQuery($snow)['cpsu_sig'];
        $hash = hash('sha256', $sig);
        $launch = \DB::table('activity_logs')->where('action', 'system.launched')->latest('id')->first();
        $this->assertStringNotContainsString($sig, (string) $launch->properties); // only the hash is kept
        auth()->logout();

        // Forged or mismatched reports are dropped, with the same answer.
        $this->postJson('/sso/report', ['aud' => 'SNOWTICKETING', 'reason' => 'bad_signature', 'link' => str_repeat('0', 64)])->assertNoContent();
        $this->postJson('/sso/report', ['aud' => 'HRIS', 'reason' => 'bad_signature', 'link' => $hash])->assertNoContent();
        $this->postJson('/sso/report', ['aud' => 'SNOWTICKETING', 'reason' => 'made_up', 'link' => $hash])->assertUnprocessable();
        $this->assertDatabaseMissing('activity_logs', ['action' => 'system.sign_in_failed']);

        // A genuine report is kept once, for the employee who clicked.
        $this->post('/sso/report', ['aud' => 'SNOWTICKETING', 'reason' => 'bad_signature', 'link' => $hash])->assertNoContent();
        $this->post('/sso/report', ['aud' => 'SNOWTICKETING', 'reason' => 'expired', 'link' => $hash])->assertNoContent();
        $this->assertSame(1, \DB::table('activity_logs')->where('action', 'system.sign_in_failed')->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'system.sign_in_failed', 'user_id' => $user->id, 'subject_id' => $snow->id]);

        $this->actingAs($this->employee(['employee', 'system-admin']))->get(route('admin.systems.edit', $snow))
            ->assertInertia(fn (Assert $page) => $page->has('signInProblems', 1)
                ->where('signInProblems.0.title', 'Key does not match')
                ->where('signInProblems.0.reported_by', 'system')
                ->where('signInProblems.0.employee', "{$user->name} ({$user->email})"));
        $this->get(route('admin.systems.edit', $other))->assertInertia(fn (Assert $page) => $page->has('signInProblems', 0));
    }

    public function test_cpsu_one_records_its_own_problem_when_it_cannot_sign()
    {
        config(['cpsu.sso_private_key_path' => storage_path('framework/testing/no-such-key.pem')]);
        $system = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one']);

        $this->actingAs($this->employee())->get(route('systems.launch', $system))->assertRedirect($system->url);
        $this->assertDatabaseHas('activity_logs', ['action' => 'system.sign_in_failed', 'subject_id' => $system->id]);
        $this->assertSame('cpsu_one_no_key', json_decode((string) \DB::table('activity_logs')->where('action', 'system.sign_in_failed')->value('properties'), true)['reason']);
    }

    public function test_secrets_live_only_in_the_database_so_generate_and_remove_never_conflict_with_env()
    {
        $this->makeSigningKey();
        $user = $this->employee();
        $admin = $this->employee(['employee', 'system-admin']);
        $snow = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'code' => 'snowticketing']);
        $doctrack = $this->system(['access_type' => 'all_employees', 'integration_method' => 'cpsu_one', 'code' => 'doctrack']);
        $doctrack->forceFill(['sso_secret' => str_repeat('c', 64)])->save();

        // The one-time migration copies .env secrets in; a secret already saved in the admin wins.
        config(['cpsu.system_sso_secrets' => ['SNOWTICKETING' => str_repeat('a', 64), 'DOCTRACK' => str_repeat('b', 64)]]);
        (require database_path('migrations/2026_12_15_000003_move_env_sso_secrets_into_database.php'))->up();
        $this->assertSame(str_repeat('a', 64), $snow->fresh()->sso_secret);
        $this->assertSame(str_repeat('c', 64), $doctrack->fresh()->sso_secret);

        // Generating replaces: only the newest secret signs links.
        $this->actingAs($admin)->post(route('admin.systems.sso-secret', $snow));
        $new = (string) $snow->fresh()->sso_secret;
        $this->assertNotSame(str_repeat('a', 64), $new);
        $q = $this->actingAs($user)->launchQuery($snow);
        $this->assertTrue(hash_equals(hash_hmac('sha256', "{$q['email']}|{$q['timestamp']}", $new), $q['sso_token']));
        $this->assertFalse(hash_equals(hash_hmac('sha256', "{$q['email']}|{$q['timestamp']}", str_repeat('a', 64)), $q['sso_token']));

        // Removing leaves nothing behind, even with the old .env entry still present.
        $this->actingAs($admin)->delete(route('admin.systems.sso-secret.remove', $snow));
        $this->assertArrayHasKey('cpsu_sig', $this->actingAs($user)->launchQuery($snow));
        $this->assertArrayNotHasKey('sso_token', $this->launchQuery($snow));
    }
}
