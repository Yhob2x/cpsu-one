<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeamsChatTest extends TestCase
{
    use RefreshDatabase;

    private const CHAT = '19:abc_def@thread.v2';

    private const PERSON = '0f3a1c2e-1111-4222-8333-944455566677';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cpsu.institutional_email_domain' => 'cpsu.test',
            'services.microsoft' => ['tenant_id' => 'tenant', 'client_id' => 'client', 'client_secret' => 'secret'],
        ]);
    }

    private function connectedUser(int $expiresIn = 3600): User
    {
        $user = User::factory()->create();
        $user->forceFill(['microsoft_token' => [
            'access_token' => 'access', 'refresh_token' => 'refresh',
            'expires_at' => now()->addSeconds($expiresIn)->timestamp, 'ms_user_id' => 'me-id',
        ]])->save();

        return $user;
    }

    private function feed(string $query): string
    {
        return '/chat/feed?'.$query;
    }

    public function test_every_page_shares_whether_messages_is_set_up_and_connected()
    {
        $this->actingAs($this->connectedUser())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('teams.enabled', true)->where('teams.connected', true));

        config(['services.microsoft.client_secret' => null]);
        $this->actingAs(User::factory()->create())->get('/chat')
            ->assertInertia(fn (Assert $page) => $page->component('chat/Index')->where('teams.enabled', false)->where('teams.connected', false));
    }

    public function test_callback_with_a_wrong_state_connects_nothing()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['teams_oauth_state' => 'expected'])
            ->get('/chat/connect/callback?state=forged&code=x')->assertRedirect(route('dashboard'));

        $this->assertNull($user->fresh()->microsoft_token);
    }

    public function test_callback_stores_the_token_encrypted_and_returns_to_the_page_it_started_from()
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'access', 'refresh_token' => 'refresh', 'expires_in' => 3600]),
            'graph.microsoft.com/v1.0/me' => Http::response(['id' => 'me-id', 'mail' => null, 'userPrincipalName' => 'GPalma@ms.cpsu.test']),
        ]);
        // A stale value (e.g. the HRIS email) does not block: the Microsoft sign-in decides.
        $user = User::factory()->create(['microsoft_email' => 'gmarpalma@cpsu.test']);

        $this->actingAs($user)->from('/announcements')->get('/chat/connect')->assertRedirectContains('login.microsoftonline.com');
        $this->get('/chat/connect/callback?state='.session('teams_oauth_state').'&code=c')->assertRedirect('/announcements');

        $this->assertSame('gpalma@ms.cpsu.test', $user->fresh()->microsoft_email);
        $this->assertSame('me-id', $user->fresh()->microsoft_token['ms_user_id']);
        $this->assertStringNotContainsString('refresh', (string) $user->fresh()->getRawOriginal('microsoft_token'));
        $this->assertArrayNotHasKey('microsoft_token', $user->fresh()->toArray());
    }

    public function test_connect_goes_to_microsoft_without_a_prefilled_email_and_never_returns_off_site()
    {
        $response = $this->actingAs(User::factory()->create(['microsoft_email' => 'juan@cpsu.test']))
            ->from('https://evil.example/x')->get('/chat/connect');

        $response->assertRedirectContains('login.microsoftonline.com');
        $this->assertStringNotContainsString('login_hint', (string) $response->headers->get('Location'));
        $this->assertSame(route('dashboard'), session('teams_return'));
    }

    public function test_first_sign_in_claims_the_account_unless_another_employee_has_it()
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'access', 'refresh_token' => 'refresh', 'expires_in' => 3600]),
            'graph.microsoft.com/v1.0/me' => Http::response(['id' => 'me-id', 'mail' => 'Maria@cpsu.test']),
        ]);

        $this->actingAs($maria = User::factory()->create())->withSession(['teams_oauth_state' => 's'])->get('/chat/connect/callback?state=s&code=c');
        $this->assertSame('maria@cpsu.test', $maria->fresh()->microsoft_email);
        $this->assertNotNull($maria->fresh()->microsoft_token);

        // Someone else signing in to Microsoft as Maria gets nothing.
        $this->actingAs($other = User::factory()->create())->withSession(['teams_oauth_state' => 's'])->get('/chat/connect/callback?state=s&code=c');
        $this->assertNull($other->fresh()->microsoft_email);
        $this->assertNull($other->fresh()->microsoft_token);
    }

    public function test_messages_are_plain_text_and_a_bad_chat_id_is_ignored()
    {
        Http::fake([
            'graph.microsoft.com/v1.0/chats/*' => Http::response(['value' => [
                ['id' => '2', 'messageType' => 'message', 'createdDateTime' => '2026-12-18T02:00:00Z', 'from' => ['user' => ['id' => 'me-id', 'displayName' => 'Me']], 'body' => ['content' => '<p>Hi <script>alert(1)</script>&amp; bye</p>'],
                    'attachments' => [['contentType' => 'reference', 'name' => 'a.pdf', 'contentUrl' => 'https://cpsu-my.sharepoint.com/a.pdf'], ['contentType' => 'reference', 'name' => 'x', 'contentUrl' => 'javascript:alert(1)']]],
                ['id' => '1', 'messageType' => 'systemEventMessage', 'createdDateTime' => '2026-12-18T01:00:00Z', 'body' => ['content' => '']],
            ]]),
        ]);
        $user = $this->connectedUser();

        $this->actingAs($user)->getJson($this->feed('parts=messages&chat='.urlencode(self::CHAT)))
            ->assertOk()->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.text', 'Hi alert(1)& bye')->assertJsonPath('messages.0.mine', true)
            ->assertJsonPath('messages.0.files', [['name' => 'a.pdf', 'url' => 'https://cpsu-my.sharepoint.com/a.pdf']]);

        $this->actingAs($user)->getJson($this->feed('parts=messages&chat='.urlencode('../users')))
            ->assertJsonPath('chat', null)->assertJsonMissingPath('messages');
    }

    public function test_chat_list_shows_unread_group_photo_person_and_only_teams_links_and_opening_marks_read()
    {
        $preview = fn (string $from, string $at) => ['createdDateTime' => $at, 'from' => ['user' => ['id' => $from]], 'body' => ['content' => '<p>Hello</p>']];
        Http::fake([
            'graph.microsoft.com/v1.0/me/chats*' => Http::response(['value' => [
                ['id' => '19:a@thread.v2', 'chatType' => 'oneOnOne', 'topic' => null, 'webUrl' => 'https://teams.microsoft.com/l/chat/a', 'members' => [['userId' => 'me-id', 'displayName' => 'Me'], ['userId' => self::PERSON, 'displayName' => 'Bernie Saquian']],
                    'lastMessagePreview' => $preview(self::PERSON, '2026-12-18T03:00:00Z'), 'viewpoint' => ['lastMessageReadDateTime' => '2026-12-18T02:00:00Z']],
                ['id' => '19:b@thread.v2', 'chatType' => 'group', 'topic' => 'MIS Office', 'webUrl' => 'javascript:alert(1)', 'members' => [],
                    'lastMessagePreview' => $preview('me-id', '2026-12-18T03:00:00Z'), 'viewpoint' => ['lastMessageReadDateTime' => '2026-12-18T01:00:00Z']],
            ]]),
            'graph.microsoft.com/v1.0/chats/*' => Http::response(['value' => []]),
        ]);

        $this->actingAs($this->connectedUser())->getJson($this->feed('parts=chats,messages&read=1&chat='.urlencode('19:a@thread.v2')))
            ->assertJsonPath('chats.0.title', 'Bernie Saquian')->assertJsonPath('chats.0.unread', true)->assertJsonPath('chats.0.group', false)
            ->assertJsonPath('chats.0.person', self::PERSON)->assertJsonPath('chats.0.url', 'https://teams.microsoft.com/l/chat/a')
            ->assertJsonPath('chats.1.unread', false)->assertJsonPath('chats.1.mine', true)->assertJsonPath('chats.1.group', true)
            ->assertJsonPath('chats.1.person', null)->assertJsonPath('chats.1.url', null);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/markChatReadForUser') && $r['user']['id'] === 'me-id');
    }

    public function test_chat_menu_marks_unread_or_hides_and_hidden_chats_are_left_out()
    {
        Http::fake([
            'graph.microsoft.com/v1.0/me/chats*' => Http::response(['value' => [
                ['id' => '19:a@thread.v2', 'chatType' => 'group', 'topic' => 'Shown', 'members' => []],
                ['id' => '19:b@thread.v2', 'chatType' => 'group', 'topic' => 'Hidden', 'members' => [], 'viewpoint' => ['isHidden' => true]],
            ]]),
            'graph.microsoft.com/*' => Http::response(null, 204),
        ]);
        $user = $this->connectedUser();

        $this->actingAs($user)->postJson('/chat/'.urlencode(self::CHAT).'/action', ['action' => 'unread'])->assertOk();
        $this->actingAs($user)->postJson('/chat/'.urlencode(self::CHAT).'/action', ['action' => 'hide'])->assertOk();
        $this->actingAs($user)->postJson('/chat/'.urlencode(self::CHAT).'/action', ['action' => 'delete'])->assertUnprocessable();
        $this->actingAs(User::factory()->create())->postJson('/chat/'.urlencode(self::CHAT).'/action', ['action' => 'hide'])->assertNotFound();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/markChatUnreadForUser') && $r['user']['id'] === 'me-id');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/hideForUser'));

        $this->actingAs($user)->getJson($this->feed('parts=chats'))
            ->assertJsonCount(1, 'chats')->assertJsonPath('chats.0.title', 'Shown');
    }

    public function test_polling_does_not_mark_a_chat_read()
    {
        Http::fake(['graph.microsoft.com/*' => Http::response(['value' => []])]);

        $this->actingAs($this->connectedUser())->getJson($this->feed('parts=messages&chat='.urlencode(self::CHAT)))->assertOk();

        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'markChatReadForUser'));
    }

    public function test_profile_photos_are_served_cached_and_missing_ones_are_404()
    {
        Cache::flush();
        Http::fake([
            'graph.microsoft.com/v1.0/users/'.self::PERSON.'/*' => Http::response('JPEGBYTES', 200, ['Content-Type' => 'image/jpeg']),
            'graph.microsoft.com/v1.0/users/*' => Http::response('', 404),
        ]);
        $user = $this->connectedUser();

        $this->actingAs($user)->get('/chat/photo/'.self::PERSON)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame('JPEGBYTES', $this->actingAs($user)->get('/chat/photo/'.self::PERSON)->getContent());
        Http::assertSentCount(1); // the second view came from the cache
        $this->assertSame(base64_encode('JPEGBYTES'), Cache::get('teams-photo:'.self::PERSON)); // text-safe for the database cache store

        $this->actingAs($user)->get('/chat/photo/aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee')->assertNotFound();
        $this->actingAs($user)->get('/chat/photo/not-a-guid')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/chat/photo/'.self::PERSON)->assertNotFound(); // not connected
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/users/'.self::PERSON.'/photos/240x240/$value'));
    }

    public function test_a_photo_without_the_240_size_falls_back_to_the_full_photo()
    {
        Cache::flush();
        Http::fake([
            'graph.microsoft.com/v1.0/users/*/photos/*' => Http::response('', 404),
            'graph.microsoft.com/v1.0/users/*/photo/*' => Http::response('FULLJPEG', 200),
        ]);

        $this->assertSame('FULLJPEG', $this->actingAs($this->connectedUser())->get('/chat/photo/'.self::PERSON)->getContent());
    }

    public function test_a_graph_error_on_a_photo_is_not_cached()
    {
        Cache::flush();
        Http::fakeSequence('graph.microsoft.com/v1.0/users/*')->push('', 403)->push('JPEGBYTES', 200);
        $user = $this->connectedUser();

        $this->actingAs($user)->get('/chat/photo/'.self::PERSON)->assertNotFound();
        $this->actingAs($user)->get('/chat/photo/'.self::PERSON)->assertOk();
    }

    public function test_send_posts_escaped_text_to_graph()
    {
        Http::fake(['graph.microsoft.com/*' => Http::response(['id' => 'new'], 201)]);

        $this->actingAs($this->connectedUser())
            ->postJson('/chat/'.urlencode(self::CHAT).'/messages', ['text' => "Good <b>morning</b>\nall"])
            ->assertOk()->assertJson(['ok' => true]);

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r['body'] === ['contentType' => 'html', 'content' => "Good &lt;b&gt;morning&lt;/b&gt;<br>\nall"]
            && ! isset($r['attachments']));
    }

    public function test_a_failed_send_says_so()
    {
        Http::fake(['graph.microsoft.com/*' => Http::response(['error' => 'x'], 500)]);

        $this->actingAs($this->connectedUser())
            ->postJson('/chat/'.urlencode(self::CHAT).'/messages', ['text' => 'Hello'])
            ->assertStatus(502)->assertJson(['message' => 'Your message was not sent. Try again.']);
    }

    public function test_a_file_is_uploaded_to_onedrive_shared_with_the_chat_and_attached()
    {
        Http::fake([
            'graph.microsoft.com/v1.0/me/drive/root:*' => Http::response(['id' => 'item-1', 'name' => 'Report 1.pdf', 'webUrl' => 'https://cpsu-my.sharepoint.com/report.pdf', 'eTag' => '"{AAAA-1111},1"']),
            'graph.microsoft.com/v1.0/chats/*/members' => Http::response(['value' => [['email' => 'Bernie@cpsu.test'], ['email' => 'me@cpsu.test']]]),
            'graph.microsoft.com/*' => Http::response(['id' => 'ok'], 201),
        ]);
        $user = $this->connectedUser();
        $user->forceFill(['microsoft_email' => 'me@cpsu.test'])->save();

        $this->actingAs($user)->postJson('/chat/'.urlencode(self::CHAT).'/messages', [
            'files' => [UploadedFile::fake()->create('Report: 1.pdf', 100, 'application/pdf')],
        ])->assertOk();

        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_contains($r->url(), 'Microsoft%20Teams%20Chat%20Files/Report_%201.pdf'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/items/item-1/invite') && $r['recipients'] === [['email' => 'bernie@cpsu.test']] && $r['roles'] === ['read']);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/messages') && $r->method() === 'POST'
            && $r['attachments'] === [['id' => 'AAAA-1111', 'contentType' => 'reference', 'contentUrl' => 'https://cpsu-my.sharepoint.com/report.pdf', 'name' => 'Report 1.pdf']]
            && $r['body']['content'] === '<attachment id="AAAA-1111"></attachment>');
    }

    public function test_an_empty_message_and_oversized_files_are_refused()
    {
        Http::fake();
        $user = $this->connectedUser();

        $this->actingAs($user)->postJson('/chat/'.urlencode(self::CHAT).'/messages', ['text' => ''])->assertJsonValidationErrors('text');
        $this->actingAs($user)->postJson('/chat/'.urlencode(self::CHAT).'/messages', ['files' => [UploadedFile::fake()->create('big.zip', 11000)]])
            ->assertJsonValidationErrors('files.0');
        Http::assertNothingSent();
    }

    public function test_a_revoked_sign_in_disconnects_instead_of_failing()
    {
        Http::fake(['login.microsoftonline.com/*' => Http::response(['error' => 'invalid_grant'], 400)]);
        $user = $this->connectedUser(expiresIn: 0);

        $this->actingAs($user)->getJson($this->feed('parts=chats'))->assertOk()->assertJsonPath('connected', false);

        $this->assertNull($user->fresh()->microsoft_token);
    }

    public function test_disconnect_forgets_the_microsoft_sign_in()
    {
        $user = $this->connectedUser();

        $this->actingAs($user)->deleteJson('/chat/connect')->assertOk();

        $this->assertNull($user->fresh()->microsoft_token);
    }

    public function test_people_searches_the_cpsu_directory_without_listing_the_employee()
    {
        Http::fake(['graph.microsoft.com/v1.0/users*' => Http::response(['value' => [
            ['id' => 'me-id', 'displayName' => 'Me Myself', 'mail' => 'me@cpsu.test'],
            ['id' => self::PERSON, 'displayName' => 'Ana Juarez', 'mail' => 'ajuarez@cpsu.test'],
        ]])]);

        $this->actingAs($this->connectedUser())->getJson('/chat/people?q=jua"rez')
            ->assertOk()->assertExactJson(['people' => [['id' => self::PERSON, 'name' => 'Ana Juarez', 'email' => 'ajuarez@cpsu.test']]]);

        Http::assertSent(fn ($r) => $r->hasHeader('ConsistencyLevel', 'eventual')
            && $r->data()['$search'] === '"displayName:juarez" OR "mail:juarez"');
    }

    public function test_start_opens_the_one_on_one_chat_with_a_colleague()
    {
        Http::fake(['graph.microsoft.com/v1.0/chats' => Http::response(['id' => self::CHAT], 201)]);

        $this->actingAs($this->connectedUser())->postJson('/chat/start', ['person' => self::PERSON])
            ->assertOk()->assertExactJson(['chat' => self::CHAT]);

        Http::assertSent(fn ($r) => $r['chatType'] === 'oneOnOne'
            && $r['members'][1]['user@odata.bind'] === "https://graph.microsoft.com/v1.0/users('".self::PERSON."')");
    }

    public function test_pasted_pictures_are_listed_and_served_through_cpsu_one()
    {
        $hosted = 'https://graph.microsoft.com/v1.0/chats/'.self::CHAT.'/messages/1700000000000/hostedContents/aWQ9eF8w+/$value';
        Http::fake([
            'graph.microsoft.com/v1.0/chats/*/messages/1700000000000/hostedContents/*' => Http::response('PNGBYTES', 200, ['Content-Type' => 'image/png']),
            'graph.microsoft.com/v1.0/chats/*/messages*' => Http::response(['value' => [[
                'id' => '1700000000000', 'messageType' => 'message', 'createdDateTime' => '2026-12-18T03:00:00Z',
                'from' => ['user' => ['id' => self::PERSON, 'displayName' => 'Ana']],
                'body' => ['content' => '<p><img src="'.$hosted.'"></p>'],
            ]]]),
        ]);
        $user = $this->connectedUser();

        $this->actingAs($user)->getJson($this->feed('parts=messages&chat='.urlencode(self::CHAT)))
            ->assertJsonPath('messages.0.images', ['aWQ9eF8w+']);

        $this->get('/chat/image?'.http_build_query(['chat' => self::CHAT, 'message' => '1700000000000', 'content' => 'aWQ9eF8w+']))
            ->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_chat_images_refuse_bad_ids_and_non_raster_content()
    {
        Http::fake(['graph.microsoft.com/*' => Http::response('<svg onload="x()"/>', 200, ['Content-Type' => 'image/svg+xml'])]);
        $this->actingAs($this->connectedUser());

        $this->get('/chat/image?'.http_build_query(['chat' => self::CHAT, 'message' => '../me', 'content' => 'a']))->assertNotFound();
        $this->get('/chat/image?'.http_build_query(['chat' => self::CHAT, 'message' => '1', 'content' => 'a']))->assertNotFound();
    }

    public function test_start_refuses_anything_but_a_microsoft_user_id()
    {
        Http::fake();

        $this->actingAs($this->connectedUser())->postJson('/chat/start', ['person' => '../me/drive'])->assertStatus(422);

        Http::assertNothingSent();
    }

    private function messageUrl(string $id = '1700000000000'): string
    {
        return '/chat/'.urlencode(self::CHAT).'/messages/'.$id;
    }

    public function test_editing_your_message_keeps_its_files_and_sends_escaped_text()
    {
        Http::fake([
            'graph.microsoft.com/v1.0/chats/*/messages/1700000000000' => Http::sequence()
                ->push(['id' => '1700000000000', 'from' => ['user' => ['id' => 'me-id']], 'body' => ['content' => 'old<attachment id="g1"></attachment>'],
                    'attachments' => [['id' => 'g1', 'contentType' => 'reference', 'contentUrl' => 'https://cpsu.sharepoint.com/f', 'name' => 'f.pdf', 'thumbnailUrl' => null]]])
                ->push(null, 204),
        ]);

        $this->actingAs($this->connectedUser())->patchJson($this->messageUrl(), ['text' => "New <b>text</b>\nline 2"])->assertOk();

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && $request['body']['content'] === 'New &lt;b&gt;text&lt;/b&gt;<br>'."\n".'line 2<attachment id="g1"></attachment>'
            && $request['attachments'] === [['id' => 'g1', 'contentType' => 'reference', 'contentUrl' => 'https://cpsu.sharepoint.com/f', 'name' => 'f.pdf']]);
    }

    public function test_others_messages_and_messages_with_pictures_cannot_be_edited()
    {
        Http::fake(['graph.microsoft.com/v1.0/chats/*/messages/*' => Http::sequence()
            ->push(['id' => '1', 'from' => ['user' => ['id' => 'someone-else']], 'body' => ['content' => 'hi']])
            ->push(['id' => '1', 'from' => ['user' => ['id' => 'me-id']], 'body' => ['content' => '<img src="https://graph.microsoft.com/v1.0/chats/x/messages/1/hostedContents/abc/$value">']]),
        ]);
        $this->actingAs($this->connectedUser());

        $this->patchJson($this->messageUrl(), ['text' => 'x'])->assertStatus(422)->assertJson(['message' => 'You can only edit your own messages.']);
        $this->patchJson($this->messageUrl(), ['text' => 'x'])->assertStatus(422);
        Http::assertNotSent(fn ($request) => $request->method() === 'PATCH');
    }

    public function test_deleting_your_message_soft_deletes_it_and_others_messages_are_refused()
    {
        Http::fake(['graph.microsoft.com/v1.0/users/me-id/chats/*/messages/*/softDelete' => Http::sequence()
            ->push(null, 204)
            ->push(['error' => ['code' => 'Forbidden']], 403),
        ]);
        $this->actingAs($this->connectedUser());

        $this->deleteJson($this->messageUrl())->assertOk();
        $this->deleteJson($this->messageUrl())->assertForbidden()->assertJson(['message' => 'You can only change your own messages.']);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://graph.microsoft.com/v1.0/users/me-id/chats/'.rawurlencode(self::CHAT).'/messages/1700000000000/softDelete');
    }

    public function test_edit_and_delete_refuse_bad_ids_and_empty_text()
    {
        Http::fake();
        $this->actingAs($this->connectedUser());

        $this->deleteJson('/chat/'.urlencode(self::CHAT).'/messages/abc')->assertNotFound();
        $this->patchJson('/chat/not-a-chat/messages/1', ['text' => 'x'])->assertNotFound();
        $this->patchJson($this->messageUrl(), ['text' => ''])->assertUnprocessable();

        Http::assertNothingSent();
    }
}
