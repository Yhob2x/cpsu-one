<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Models\User;
use App\Services\PushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/device-1';

    private string $keys;

    protected function setUp(): void
    {
        parent::setUp();
        $this->keys = tempnam(sys_get_temp_dir(), 'push');
        file_put_contents($this->keys, json_encode(['publicKey' => 'BPublicKeyForTests', 'privateKey' => 'private-key-for-tests']));
        config([
            'services.webpush.keys_path' => $this->keys,
            'services.hris.url' => 'https://hris.test/api',
            'services.hris.token' => 'secret',
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->keys);
        @unlink(str_replace('-broken', '', $this->keys));
        parent::tearDown();
    }

    public function test_the_keys_are_created_once_on_first_use_without_any_env_setting(): void
    {
        $path = sys_get_temp_dir().'/push-new-'.uniqid().'/webpush-keys.json';
        config(['services.webpush.keys_path' => $path]);

        try {
            $public = PushNotifier::publicKey();
            $this->assertNotNull($public, 'OpenSSL could not create a P-256 key');
            // Browsers take an uncompressed P-256 point: 65 bytes, base64url without padding.
            $this->assertSame(65, strlen(base64_decode(strtr($public, '-_', '+/'))));
            $this->assertSame(32, strlen(base64_decode(strtr(PushNotifier::keys()['privateKey'], '-_', '+/'))));
            $this->assertFileExists($path);
            $this->assertSame($public, json_decode((string) file_get_contents($path), true)['publicKey']);
        } finally {
            @unlink($path);
            @rmdir(dirname($path));
        }
    }

    // A key file this server cannot use (unreadable or damaged): push stays off.
    private function pushUnavailable(): void
    {
        file_put_contents($this->keys .= '-broken', 'not json');
        config(['services.webpush.keys_path' => $this->keys]);
    }

    /** @param  list<array<string, mixed>>  $announcements */
    private function hrisReturns(array $announcements): void
    {
        Cache::forget('hris.announcements');
        Http::fake(['hris.test/api/v1/announcements/list' => Http::response(['data' => $announcements])]);
    }

    private function subscriber(?string $campus, string $endpoint, string $status = 'active'): User
    {
        $user = User::factory()->create(['status' => $status]);
        $user->employeeProfile()->updateOrCreate([], ['employee_number' => 'E-'.$user->id, 'campus' => $campus]);
        $user->pushSubscriptions()->create(['endpoint' => $endpoint, 'p256dh' => 'p', 'auth' => 'a']);

        return $user;
    }

    public function test_the_public_key_is_shared_with_pages_only_when_available(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/announcements')
            ->assertInertia(fn (Assert $page) => $page->where('push.key', 'BPublicKeyForTests'));

        $this->pushUnavailable();
        $this->actingAs($user)->get('/announcements')
            ->assertInertia(fn (Assert $page) => $page->where('push.key', null));
    }

    public function test_an_employee_turns_notifications_on_and_off_for_a_device(): void
    {
        $user = User::factory()->create();
        $body = ['endpoint' => self::ENDPOINT, 'keys' => ['p256dh' => 'BKey', 'auth' => 'secret16']];

        $this->actingAs($user)->postJson('/push/subscriptions', $body)->assertCreated();
        $this->actingAs($user)->postJson('/push/subscriptions', $body)->assertCreated();
        $this->assertSame(1, PushSubscription::count());
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $user->id, 'p256dh' => 'BKey', 'auth' => 'secret16']);

        // Someone else signs in on the same browser: the device's notifications follow them.
        $other = User::factory()->create();
        $this->actingAs($other)->postJson('/push/subscriptions', $body)->assertCreated();
        $this->assertDatabaseHas('push_subscriptions', ['endpoint' => self::ENDPOINT, 'user_id' => $other->id]);

        // Only the owner can remove it.
        $this->actingAs($user)->deleteJson('/push/subscriptions', ['endpoint' => self::ENDPOINT])->assertNoContent();
        $this->assertSame(1, PushSubscription::count());
        $this->actingAs($other)->deleteJson('/push/subscriptions', ['endpoint' => self::ENDPOINT])->assertNoContent();
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_subscriptions_are_validated_and_refused_when_push_is_not_set_up(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/push/subscriptions', ['endpoint' => 'http://insecure.test/x', 'keys' => []])
            ->assertUnprocessable()->assertJsonValidationErrors(['endpoint', 'keys.p256dh', 'keys.auth']);

        $this->pushUnavailable();
        $this->actingAs($user)->postJson('/push/subscriptions', ['endpoint' => self::ENDPOINT, 'keys' => ['p256dh' => 'p', 'auth' => 'a']])
            ->assertNotFound();
    }

    public function test_guests_cannot_subscribe(): void
    {
        $this->postJson('/push/subscriptions', [])->assertUnauthorized();
    }

    public function test_the_first_run_marks_current_announcements_as_sent_without_notifying(): void
    {
        $this->subscriber(null, self::ENDPOINT);
        $this->hrisReturns([['id' => 12, 'title' => 'DTR deadline', 'details' => null, 'campus' => null]]);
        $this->mock(PushNotifier::class)->shouldNotReceive('send');

        $this->artisan('hris:notify')->assertSuccessful();

        $this->assertEqualsCanonicalizing([0, 12], DB::table('hris_announcement_pushes')->pluck('announcement_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_a_new_announcement_is_pushed_once_to_its_campus_and_to_active_employees_only(): void
    {
        DB::table('hris_announcement_pushes')->insert(['announcement_id' => 0]);
        $this->subscriber('CPSU Kabankalan', 'https://push.test/kabankalan');
        $this->subscriber('CPSU Main', 'https://push.test/main');
        $this->subscriber('cpsu kabankalan ', 'https://push.test/inactive', 'inactive');
        $this->hrisReturns([
            ['id' => 14, 'title' => 'Campus fire drill', 'details' => '<p>Bring your <b>ID</b>.</p>', 'campus' => 'cpsu kabankalan'],
            ['id' => 15, 'title' => 'Year-end party', 'details' => null, 'campus' => null],
        ]);

        $sent = [];
        $this->mock(PushNotifier::class)->shouldReceive('send')->twice()
            ->andReturnUsing(function ($subs, array $payload) use (&$sent) {
                $sent[$payload['tag']] = ['to' => collect($subs)->pluck('endpoint')->sort()->values()->all(), 'payload' => $payload];

                return count($sent[$payload['tag']]['to']);
            });

        $this->artisan('hris:notify')->assertSuccessful();

        $this->assertSame(['https://push.test/kabankalan'], $sent['hris-14']['to']);
        $this->assertSame('Campus fire drill', $sent['hris-14']['payload']['title']);
        $this->assertSame('Bring your ID.', $sent['hris-14']['payload']['body']);
        $this->assertStringEndsWith('/announcements', $sent['hris-14']['payload']['url']);
        $this->assertSame(['https://push.test/kabankalan', 'https://push.test/main'], $sent['hris-15']['to']);
        $this->assertSame('New announcement from HRIS', $sent['hris-15']['payload']['body']);
    }

    public function test_an_announcement_already_pushed_is_not_sent_again(): void
    {
        DB::table('hris_announcement_pushes')->insert([['announcement_id' => 0], ['announcement_id' => 14]]);
        $this->subscriber(null, self::ENDPOINT);
        $this->hrisReturns([['id' => 14, 'title' => 'Campus fire drill', 'details' => null, 'campus' => null]]);
        $this->mock(PushNotifier::class)->shouldNotReceive('send');

        $this->artisan('hris:notify')->assertSuccessful();
    }

    public function test_nothing_is_fetched_when_push_is_not_set_up(): void
    {
        $this->pushUnavailable();
        Http::fake();

        $this->artisan('hris:notify')->expectsOutputToContain('Push notifications are off')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_hris_being_down_fails_the_run_without_recording_anything(): void
    {
        Cache::forget('hris.announcements');
        Http::fake(['*' => Http::response(null, 503)]);

        $this->artisan('hris:notify')->assertFailed();

        $this->assertSame(0, DB::table('hris_announcement_pushes')->count());
    }
}
