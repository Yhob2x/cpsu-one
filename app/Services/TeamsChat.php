<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Teams chat through Microsoft Graph, acting as the signed-in employee (delegated permissions).
 * The employee's Microsoft sign-in is kept, encrypted, in users.microsoft_token.
 *
 * Cost: only non-metered endpoints (/me, /me/chats, /chats/{id}/messages). Do not add getAllMessages,
 * export APIs or chat change-notification subscriptions: those are metered (billed) or need Microsoft's approval.
 */
class TeamsChat
{
    private const GRAPH = 'https://graph.microsoft.com/v1.0';

    /** The chat menu's actions (Graph endpoints); each changes the chat for this employee only, as in Teams. */
    public const ACTIONS = ['read' => 'markChatReadForUser', 'unread' => 'markChatUnreadForUser', 'hide' => 'hideForUser'];

    // Files.ReadWrite: attachments are uploaded to the sender's OneDrive, as Teams itself does.
    // User.ReadBasic.All: colleagues' profile photos.
    private const SCOPES = 'offline_access User.Read User.ReadBasic.All Chat.ReadWrite Files.ReadWrite';

    /** Teams keeps chat attachments in this OneDrive folder; using it puts them where employees expect them. */
    private const FILES_FOLDER = 'Microsoft Teams Chat Files';

    public static function enabled(): bool
    {
        return filled(config('services.microsoft.tenant_id'))
            && filled(config('services.microsoft.client_id'))
            && filled(config('services.microsoft.client_secret'));
    }

    /** Graph chat ids look like 19:abc_def@thread.v2; anything else could reach other Graph paths. */
    public static function validChatId(string $id): bool
    {
        return (bool) preg_match('/^19:[A-Za-z0-9_\-.:]+@(thread\.v2|unq\.gbl\.spaces|thread\.skype)$/', $id);
    }

    /** Teams chat message ids are numbers (milliseconds since 1970). */
    public static function validMessageId(string $id): bool
    {
        return (bool) preg_match('/^\d{1,20}$/', $id);
    }

    /** Microsoft user ids are GUIDs; anything else is not passed to Graph. */
    public static function validUserId(string $id): bool
    {
        return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
    }

    /** A colleague's profile photo (JPEG bytes), or null when they have none. */
    public function photo(User $user, string $msUserId): ?string
    {
        $token = $this->accessToken($user);
        $base = self::GRAPH.'/users/'.rawurlencode($msUserId);

        // 240 px keeps an avatar ~100 KB (full size can be MBs); not every account has the sizes, so fall back.
        foreach (['/photos/240x240/$value', '/photo/$value'] as $path) {
            $response = Http::withToken($token)->timeout(10)->get($base.$path);
            if ($response->status() !== 404) {
                return $response->throw()->body();
            }
        }

        return null;
    }

    public function authorizeUrl(string $state): string
    {
        return $this->authority().'/authorize?'.http_build_query([
            'client_id' => config('services.microsoft.client_id'),
            'response_type' => 'code',
            'redirect_uri' => route('chat.callback'),
            'response_mode' => 'query',
            'scope' => self::SCOPES,
            'state' => $state,
            // No login_hint or prompt: Microsoft reuses the browser's CPSU sign-in, else asks for the email once.
        ]);
    }

    /**
     * Swap the authorization code for tokens and keep them on the user.
     * Returns null on success, else the message to show.
     */
    public function connect(User $user, string $code): ?string
    {
        $token = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => route('chat.callback')]);
        $me = Http::withToken($token['access_token'])->acceptJson()->timeout(10)->get(self::GRAPH.'/me')->throw()->json();

        $addresses = array_values(array_map(fn ($a) => Str::lower((string) $a), array_filter([$me['mail'] ?? null, $me['userPrincipalName'] ?? null])));

        // The account the employee just signed in with (CPSU tenant only) becomes theirs, unless another employee has it.
        if ($addresses === [] || User::whereIn('microsoft_email', $addresses)->whereKeyNot($user->id)->exists()) {
            Log::info('Teams connect refused: Microsoft account already linked to another user', ['user_id' => $user->id, 'signed_in' => $addresses]);

            return 'This Microsoft 365 account ('.(implode(' / ', $addresses) ?: 'no email').') is already linked to another CPSU ONE account. Contact the CPSU ONE administrators.';
        }
        $user->microsoft_email = $addresses[0];

        $this->store($user, $token, (string) $me['id']);

        return null;
    }

    public function disconnect(User $user): void
    {
        $user->forceFill(['microsoft_token' => null])->save();
    }

    /** @return list<array{id: string, title: string, group: bool, person: ?string, preview: ?string, mine: bool, at: ?string, unread: bool, url: ?string}> */
    public function chats(User $user): array
    {
        $me = $user->microsoft_token['ms_user_id'] ?? null;
        $chats = $this->list($user, '/me/chats', [
            '$expand' => 'members,lastMessagePreview',
            '$orderby' => 'lastMessagePreview/createdDateTime desc',
            '$top' => 50,
        ]);

        // Graph JSON is untyped: every field is read as a string here, once.
        // Hidden chats are left out; Teams unhides one when a new message arrives.
        return array_map(function (array $c) use ($me) {
            $others = array_filter((array) ($c['members'] ?? []), fn ($m) => is_array($m) && ($m['userId'] ?? null) !== $me);
            $names = implode(', ', array_filter(array_map(fn (array $m) => (string) ($m['displayName'] ?? ''), $others)));
            $preview = is_array($c['lastMessagePreview'] ?? null) ? $c['lastMessagePreview'] : null;
            $at = $preview ? (string) ($preview['createdDateTime'] ?? '') : null;
            $mine = $preview && ($preview['from']['user']['id'] ?? null) === $me;
            $readAt = (string) ($c['viewpoint']['lastMessageReadDateTime'] ?? '');
            $url = (string) ($c['webUrl'] ?? '');

            return [
                'id' => (string) $c['id'],
                'title' => (string) ($c['topic'] ?? '') ?: ($names ?: 'Chat'),
                'group' => ($c['chatType'] ?? '') !== 'oneOnOne',
                // The other person in a 1:1 chat, for their profile photo.
                'person' => ($c['chatType'] ?? '') === 'oneOnOne' ? ((string) (array_values($others)[0]['userId'] ?? '') ?: null) : null,
                'preview' => $preview ? Str::limit(self::text((string) ($preview['body']['content'] ?? '')), 80) : null,
                'mine' => $mine,
                'at' => $at,
                // Unread: the newest message is someone else's and came after the employee last read the chat.
                'unread' => $at && ! $mine && ($readAt === '' || strtotime($at) > strtotime($readAt)),
                'url' => str_starts_with($url, 'https://teams.microsoft.com/') ? $url : null,
            ];
        }, array_values(array_filter($chats, fn (array $c) => empty($c['viewpoint']['isHidden']))));
    }

    /**
     * Latest 50 messages, oldest first.
     *
     * @return list<array{id: string, from: string, person: string, mine: bool, text: string, at: string, files: list<array{name: string, url: string}>, images: list<string>}>
     */
    public function messages(User $user, string $chatId): array
    {
        $me = $user->microsoft_token['ms_user_id'] ?? null;
        $messages = $this->list($user, '/chats/'.rawurlencode($chatId).'/messages', ['$top' => 50]);

        // Graph returns newest first; system events and deleted messages are left out.
        $real = array_filter($messages, fn (array $m) => ($m['messageType'] ?? '') === 'message' && empty($m['deletedDateTime']));

        return array_map(fn (array $m) => [
            'id' => (string) $m['id'],
            'from' => (string) ($m['from']['user']['displayName'] ?? 'Unknown'),
            'person' => (string) ($m['from']['user']['id'] ?? ''),
            'mine' => ($m['from']['user']['id'] ?? null) === $me,
            'text' => self::text((string) ($m['body']['content'] ?? '')),
            'at' => (string) ($m['createdDateTime'] ?? ''),
            'edited' => ! empty($m['lastEditedDateTime']),
            // Shared files (OneDrive/SharePoint links); only https links are passed on.
            'files' => array_values(array_map(fn (array $a) => ['name' => (string) ($a['name'] ?? 'File'), 'url' => (string) $a['contentUrl']], array_filter(
                (array) ($m['attachments'] ?? []),
                fn ($a) => is_array($a) && ($a['contentType'] ?? '') === 'reference' && str_starts_with((string) ($a['contentUrl'] ?? ''), 'https://'),
            ))),
            // Pasted pictures are Graph "hosted contents"; the page loads them through CPSU ONE (/chat/image).
            'images' => self::hostedContentIds((string) ($m['body']['content'] ?? '')),
        ], array_reverse(array_values($real)));
    }

    /**
     * CPSU personnel in the Microsoft 365 directory whose name or email starts with a word of $query.
     *
     * @return list<array{id: string, name: string, email: ?string}>
     */
    public function people(User $user, string $query): array
    {
        $me = $user->microsoft_token['ms_user_id'] ?? null;
        $q = str_replace(['"', '\\'], '', $query); // the term sits inside a quoted $search clause
        $people = Http::withToken($this->accessToken($user))->acceptJson()->timeout(10)
            ->withHeaders(['ConsistencyLevel' => 'eventual']) // required by $search on /users
            ->get(self::GRAPH.'/users', [
                '$search' => "\"displayName:{$q}\" OR \"mail:{$q}\"",
                '$select' => 'id,displayName,mail',
                '$orderby' => 'displayName',
                '$top' => 15,
                '$count' => 'true',
            ])->throw()->json('value', []);

        return array_values(array_map(fn (array $p) => [
            'id' => (string) $p['id'],
            'name' => (string) ($p['displayName'] ?? '') ?: 'Unknown',
            'email' => isset($p['mail']) ? (string) $p['mail'] : null,
        ], array_filter($people, fn ($p) => is_array($p) && ($p['id'] ?? null) !== $me)));
    }

    /** The 1:1 chat with a colleague; Graph returns the existing one when there is one. */
    public function startChat(User $user, string $msUserId): string
    {
        $member = fn (string $id) => [
            '@odata.type' => '#microsoft.graph.aadUserConversationMember',
            'roles' => ['owner'],
            'user@odata.bind' => self::GRAPH."/users('{$id}')",
        ];

        return (string) Http::withToken($this->accessToken($user))->acceptJson()->timeout(20)
            ->post(self::GRAPH.'/chats', [
                'chatType' => 'oneOnOne',
                'members' => [$member((string) $user->microsoft_token['ms_user_id']), $member($msUserId)],
            ])->throw()->json('id');
    }

    /** @return list<string> ids of the pictures pasted into a message body (<img src=".../hostedContents/{id}/$value">) */
    public static function hostedContentIds(string $html): array
    {
        preg_match_all('#/hostedContents/([A-Za-z0-9+/=_\-]+)/\$value#', $html, $found);

        return array_values(array_unique($found[1]));
    }

    /** Hosted content ids are base64; anything else is not passed to Graph. */
    public static function validContentId(string $id): bool
    {
        return (bool) preg_match('#^[A-Za-z0-9+/=_\-]{1,1000}$#', $id);
    }

    /**
     * A picture pasted into a chat message, read as the employee (so only chats they are in).
     *
     * @return array{0: string, 1: string} bytes and content type
     */
    public function image(User $user, string $chatId, string $messageId, string $contentId): array
    {
        $response = Http::withToken($this->accessToken($user))->timeout(20)
            ->get(self::GRAPH.'/chats/'.rawurlencode($chatId).'/messages/'.rawurlencode($messageId).'/hostedContents/'.rawurlencode($contentId).'/$value')
            ->throw();

        return [$response->body(), (string) $response->header('Content-Type')];
    }

    /** Opening a chat here counts as reading it, in Teams too. */
    public function markRead(User $user, string $chatId): void
    {
        $this->act($user, $chatId, 'read');
    }

    /** @param  key-of<self::ACTIONS>  $action */
    public function act(User $user, string $chatId, string $action): void
    {
        Http::withToken($this->accessToken($user))->acceptJson()->timeout(10)
            ->post(self::GRAPH.'/chats/'.rawurlencode($chatId).'/'.self::ACTIONS[$action], ['user' => [
                'id' => $user->microsoft_token['ms_user_id'] ?? null,
                'tenantId' => config('services.microsoft.tenant_id'),
            ]])->throw();
    }

    /**
     * Send text and/or files. Files go to the sender's OneDrive, are shared with the chat's members only,
     * and are attached to the message the way Teams does it.
     *
     * @param  list<UploadedFile>  $files
     */
    public function send(User $user, string $chatId, string $text, array $files = []): void
    {
        $token = $this->accessToken($user);
        $attachments = [];
        $members = $files ? $this->memberEmails($user, $chatId) : [];

        foreach ($files as $file) {
            // OneDrive refuses these characters in file names.
            $name = preg_replace('/["*:<>?\/\\\\|]/', '_', basename($file->getClientOriginalName())) ?: 'file';
            $item = Http::withToken($token)->acceptJson()->timeout(120)
                ->withBody((string) $file->get(), $file->getMimeType() ?: 'application/octet-stream')
                ->put(self::GRAPH.'/me/drive/root:/'.rawurlencode(self::FILES_FOLDER).'/'.rawurlencode($name).':/content?@microsoft.graph.conflictBehavior=rename')
                ->throw()->json();

            if ($members !== []) {
                Http::withToken($token)->acceptJson()->timeout(20)
                    ->post(self::GRAPH.'/me/drive/items/'.rawurlencode((string) $item['id']).'/invite', [
                        'requireSignIn' => true, 'sendInvitation' => false, 'roles' => ['read'],
                        'recipients' => array_map(fn (string $email) => ['email' => $email], $members),
                    ])->throw();
            }

            // Teams identifies a file attachment by the GUID inside the item's eTag ("{GUID},version").
            $guid = trim(explode(',', (string) $item['eTag'])[0], '"{}');
            $attachments[] = ['id' => $guid, 'contentType' => 'reference', 'contentUrl' => (string) $item['webUrl'], 'name' => (string) $item['name']];
        }

        $html = nl2br(e($text), false).implode('', array_map(fn (array $a) => '<attachment id="'.e($a['id']).'"></attachment>', $attachments));

        Http::withToken($token)->acceptJson()->timeout(20)
            ->post(self::GRAPH.'/chats/'.rawurlencode($chatId).'/messages', array_filter([
                'body' => ['contentType' => 'html', 'content' => $html],
                'attachments' => $attachments,
            ]))->throw();
    }

    /**
     * Changes the text of one of the user's own messages; its files stay attached.
     * Messages with pasted pictures are refused: Teams would drop the pictures.
     *
     * @throws InvalidArgumentException not the user's message, or it has pictures
     */
    public function editMessage(User $user, string $chatId, string $messageId, string $text): void
    {
        $token = $this->accessToken($user);
        $url = self::GRAPH.'/chats/'.rawurlencode($chatId).'/messages/'.rawurlencode($messageId);
        $message = Http::withToken($token)->acceptJson()->timeout(10)->get($url)->throw()->json();

        if (($message['from']['user']['id'] ?? null) !== ($user->microsoft_token['ms_user_id'] ?? null)) {
            throw new InvalidArgumentException('You can only edit your own messages.');
        }
        if (self::hostedContentIds((string) ($message['body']['content'] ?? '')) !== []) {
            throw new InvalidArgumentException('Messages with pictures can only be edited in the Teams app.');
        }

        $attachments = array_values(array_map(fn (array $a) => [
            'id' => (string) $a['id'], 'contentType' => 'reference', 'contentUrl' => (string) $a['contentUrl'], 'name' => (string) ($a['name'] ?? 'File'),
        ], array_filter((array) ($message['attachments'] ?? []), fn ($a) => is_array($a) && ($a['contentType'] ?? '') === 'reference' && isset($a['id'], $a['contentUrl']))));
        $html = nl2br(e($text), false).implode('', array_map(fn (array $a) => '<attachment id="'.e($a['id']).'"></attachment>', $attachments));

        Http::withToken($token)->acceptJson()->timeout(20)
            ->patch($url, array_filter(['body' => ['contentType' => 'html', 'content' => $html], 'attachments' => $attachments]))
            ->throw();
    }

    /** Deletes one of the user's own messages (Teams shows "This message has been deleted"); Graph refuses others' messages (403). */
    public function deleteMessage(User $user, string $chatId, string $messageId): void
    {
        $me = (string) ($user->microsoft_token['ms_user_id'] ?? '');

        Http::withToken($this->accessToken($user))->acceptJson()->timeout(10)
            ->send('POST', self::GRAPH.'/users/'.rawurlencode($me).'/chats/'.rawurlencode($chatId).'/messages/'.rawurlencode($messageId).'/softDelete')
            ->throw();
    }

    /** @return list<string> the other members' email addresses, to share an attachment with */
    private function memberEmails(User $user, string $chatId): array
    {
        $own = Str::lower((string) $user->microsoft_email);

        return array_values(array_unique(array_filter(
            array_map(fn (array $m) => Str::lower((string) ($m['email'] ?? '')), $this->list($user, '/chats/'.rawurlencode($chatId).'/members')),
            fn (string $email) => $email !== '' && $email !== $own,
        )));
    }

    /** Teams bodies are HTML; show them as plain text so nothing from a chat runs in CPSU ONE. */
    public static function text(string $html): string
    {
        $html = preg_replace(['/<br\s*\/?>/i', '/<\/(p|div)>/i'], "\n", $html) ?? '';

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
    }

    /**
     * The "value" list of a Graph collection.
     *
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function list(User $user, string $path, array $query = []): array
    {
        return Http::withToken($this->accessToken($user))->acceptJson()->timeout(10)
            ->get(self::GRAPH.$path, $query)->throw()->json('value', []);
    }

    /** A valid access token, refreshed when it is about to expire. Throws when the user must connect again. */
    private function accessToken(User $user): string
    {
        $stored = $user->microsoft_token ?? throw new RuntimeException('Teams is not connected.');

        if ($stored['expires_at'] > now()->addMinute()->timestamp) {
            return $stored['access_token'];
        }

        try {
            $token = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $stored['refresh_token']]);
        } catch (RequestException $e) {
            // Revoked, expired or password changed: forget it so the page asks to connect again.
            $this->disconnect($user);
            throw $e;
        }

        return $this->store($user, $token, $stored['ms_user_id']);
    }

    /** @param  array{access_token: string, refresh_token?: string, expires_in?: int}  $token */
    private function store(User $user, array $token, string $msUserId): string
    {
        $user->forceFill(['microsoft_token' => [
            'access_token' => $token['access_token'],
            // Microsoft may rotate it; keep the old one when it does not.
            'refresh_token' => $token['refresh_token'] ?? $user->microsoft_token['refresh_token'] ?? null,
            'expires_at' => now()->addSeconds((int) ($token['expires_in'] ?? 3600))->timestamp,
            'ms_user_id' => $msUserId,
        ]])->save();

        return $token['access_token'];
    }

    /**
     * @param  array<string, string>  $params
     * @return array{access_token: string, refresh_token?: string, expires_in?: int}
     */
    private function tokenRequest(array $params): array
    {
        return Http::asForm()->acceptJson()->timeout(10)->post($this->authority().'/token', $params + [
            'client_id' => config('services.microsoft.client_id'),
            'client_secret' => config('services.microsoft.client_secret'),
            'scope' => self::SCOPES,
        ])->throw()->json();
    }

    private function authority(): string
    {
        return 'https://login.microsoftonline.com/'.config('services.microsoft.tenant_id').'/oauth2/v2.0';
    }
}
