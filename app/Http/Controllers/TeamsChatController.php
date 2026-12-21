<?php

namespace App\Http\Controllers;

use App\Services\TeamsChat;
use App\Support\Audit;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Messages: the employee's own Microsoft Teams chats, read and sent through Microsoft Graph.
 * The chat UI (floating panel on every page, and the full /chat page) loads its data from feed() as JSON.
 */
class TeamsChatController extends Controller
{
    public function __construct(private TeamsChat $teams) {}

    public function index(Request $request): Response
    {
        $chat = $request->query('chat');

        return Inertia::render('chat/Index', ['chat' => is_string($chat) && TeamsChat::validChatId($chat) ? $chat : null]);
    }

    /** ?parts=chats,messages &chat=<id> &read=1 (mark that chat read: only when it is opened, not on polls). */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();
        $chat = $request->query('chat');
        $chat = is_string($chat) && TeamsChat::validChatId($chat) ? $chat : null;
        $parts = explode(',', (string) $request->query('parts', 'chats'));
        $live = TeamsChat::enabled() && $user->microsoft_token !== null;
        $data = [];
        $error = null;

        try {
            if ($live && $chat && $request->boolean('read')) {
                rescue(fn () => $this->teams->markRead($user, $chat)); // a failure only leaves it unread
            }
            if ($live && in_array('chats', $parts, true)) {
                $data['chats'] = $this->teams->chats($user);
            }
            if ($live && $chat && in_array('messages', $parts, true)) {
                $data['messages'] = $this->teams->messages($user, $chat);
            }
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            report($e);
            $error = 'Teams could not be reached. Try again in a moment.';
        }

        // Read last: a sign-in that expired during this request shows as disconnected.
        return response()->json($data + [
            'enabled' => TeamsChat::enabled(),
            'connected' => $user->microsoft_token !== null,
            'chat' => $chat,
            'error' => $user->microsoft_token !== null ? $error : null,
        ]);
    }

    public function send(Request $request, string $chat): JsonResponse
    {
        abort_unless(TeamsChat::enabled() && TeamsChat::validChatId($chat), 404);
        // shortcut: 3 files of 10 MB keep one send under PHP's 40 MB post limit; raise both together for bigger files.
        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:4000', 'required_without:files'],
            'files' => ['array', 'max:3'],
            'files.*' => ['file', 'max:10240'],
        ], [
            'text.required_without' => 'Type a message or attach a file.',
            'files.max' => 'Attach up to 3 files at a time.',
            'files.*.max' => 'Each file can be up to 10 MB.',
        ]);

        try {
            $this->teams->send($request->user(), $chat, (string) ($data['text'] ?? ''), array_values($request->file('files', [])));
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            report($e);
            $denied = $e instanceof RequestException && $e->response->status() === 403;

            return response()->json(['message' => $denied
                ? 'Files could not be shared. Disconnect Teams, connect again and accept the new permissions.'
                : 'Your message was not sent. Try again.'], 502);
        }

        return response()->json(['ok' => true]);
    }

    /** The chat menu: mark read or unread, or hide (for this employee only, as in Teams). */
    public function action(Request $request, string $chat): JsonResponse
    {
        abort_unless(TeamsChat::enabled() && TeamsChat::validChatId($chat) && $request->user()->microsoft_token !== null, 404);
        $action = $request->validate(['action' => ['required', Rule::in(array_keys(TeamsChat::ACTIONS))]])['action'];

        try {
            $this->teams->act($request->user(), $chat, $action);
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'Teams could not be reached. Try again.'], 502);
        }

        return response()->json(['ok' => true]);
    }

    /** Changes the text of one of the user's own messages. */
    public function editMessage(Request $request, string $chat, string $message): JsonResponse
    {
        $this->ownMessageRoute($request, $chat, $message);
        $text = $request->validate(['text' => ['required', 'string', 'max:4000']], ['text.required' => 'Type the new message.'])['text'];

        return $this->changeMessage(fn () => $this->teams->editMessage($request->user(), $chat, $message, $text), 'Your message was not changed. Try again.');
    }

    /** Deletes one of the user's own messages. */
    public function deleteMessage(Request $request, string $chat, string $message): JsonResponse
    {
        $this->ownMessageRoute($request, $chat, $message);

        return $this->changeMessage(fn () => $this->teams->deleteMessage($request->user(), $chat, $message), 'Your message was not deleted. Try again.');
    }

    private function ownMessageRoute(Request $request, string $chat, string $message): void
    {
        abort_unless(TeamsChat::enabled() && TeamsChat::validChatId($chat) && TeamsChat::validMessageId($message)
            && $request->user()->microsoft_token !== null, 404);
    }

    private function changeMessage(callable $change, string $failed): JsonResponse
    {
        try {
            $change();
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            report($e);
            $denied = $e instanceof RequestException && $e->response->status() === 403;

            return response()->json(['message' => $denied ? 'You can only change your own messages.' : $failed], $denied ? 403 : 502);
        }

        return response()->json(['ok' => true]);
    }

    /** ?q= : CPSU personnel in the Teams directory, to start a chat with someone not yet in the list. */
    public function people(Request $request): JsonResponse
    {
        abort_unless(TeamsChat::enabled() && $request->user()->microsoft_token !== null, 404);
        $q = $request->validate(['q' => ['required', 'string', 'min:2', 'max:60']])['q'];

        try {
            return response()->json(['people' => $this->teams->people($request->user(), $q)]);
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            report($e);

            return response()->json(['people' => [], 'message' => 'The CPSU directory could not be searched. Try again.'], 502);
        }
    }

    /** Open (or create) the 1:1 chat with a colleague; returns its id. */
    public function start(Request $request): JsonResponse
    {
        abort_unless(TeamsChat::enabled(), 404);
        $person = $request->validate(['person' => ['required', 'string']])['person'];
        abort_unless(TeamsChat::validUserId($person), 422);

        try {
            $chat = $this->teams->startChat($request->user(), $person);
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'The chat could not be opened. Try again.'], 502);
        }
        abort_unless(TeamsChat::validChatId($chat), 502);

        return response()->json(['chat' => $chat]);
    }

    /** ?chat= &message= &content= : a picture pasted into a chat message, fetched as the employee. */
    public function image(Request $request): SymfonyResponse
    {
        $chat = (string) $request->query('chat');
        $message = (string) $request->query('message');
        $content = (string) $request->query('content');
        abort_unless(TeamsChat::enabled() && $request->user()->microsoft_token !== null
            && TeamsChat::validChatId($chat) && preg_match('/^\d{1,20}$/', $message) && TeamsChat::validContentId($content), 404);

        [$bytes, $type] = rescue(fn () => $this->teams->image($request->user(), $chat, $message, $content), [null, ''], false);
        $type = strtolower(trim(explode(';', $type)[0]));
        // Raster images only: an SVG or HTML body served from this origin could run script.
        abort_unless($bytes !== null && in_array($type, ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/bmp'], true), 404);

        return response($bytes, 200, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            // Private: a chat picture is only for this employee's browser.
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /** A colleague's Teams profile photo, cached a day for everyone (CPSU staff all see the same photos). */
    public function photo(Request $request, string $person): SymfonyResponse
    {
        abort_unless(TeamsChat::enabled() && TeamsChat::validUserId($person) && $request->user()->microsoft_token !== null, 404);

        // '' = no photo; cached too, so people without one cost one Graph call a day, not one per view.
        // A Graph error (e.g. 403 before consent) is not cached, so the photo shows once it is fixed.
        $photo = Cache::get('teams-photo:'.$person);
        if ($photo === null) {
            $photo = rescue(fn () => $this->teams->photo($request->user(), $person) ?? '', null, false);
            abort_if($photo === null, 404);
            // base64: the database cache store's text column rejects raw JPEG bytes.
            $photo = base64_encode($photo);
            Cache::put('teams-photo:'.$person, $photo, now()->addDay());
        }
        abort_if($photo === '', 404);

        return response(base64_decode($photo), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=86400']);
    }

    public function redirect(Request $request): SymfonyResponse
    {
        abort_unless(TeamsChat::enabled(), 404);
        $state = Str::random(40);
        $request->session()->put('teams_oauth_state', $state);
        // Come back to the page the employee connected from (the panel opens on any page).
        $back = url()->previous();
        $request->session()->put('teams_return', Str::startsWith($back, url('/')) && ! Str::contains($back, '/chat/connect') ? $back : route('dashboard'));

        return Inertia::location($this->teams->authorizeUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(TeamsChat::enabled(), 404);
        $expected = $request->session()->pull('teams_oauth_state');
        $code = $request->query('code');

        if (! is_string($expected) || ! hash_equals($expected, (string) $request->query('state')) || ! is_string($code)) {
            return $this->finish($request, 'error', 'Connecting to Teams was cancelled or expired. Please try again.');
        }

        try {
            $message = $this->teams->connect($request->user(), $code);
        } catch (RequestException|ConnectionException $e) {
            report($e);
            $message = 'Teams could not be connected. Try again, or contact the CPSU ONE administrators.';
        }

        if ($message !== null) {
            return $this->finish($request, 'error', $message);
        }

        Audit::log('teams.connected', $request->user());

        return $this->finish($request, 'success', 'Microsoft Teams is connected. Your chats are in Messages.');
    }

    public function disconnect(Request $request): JsonResponse
    {
        $this->teams->disconnect($request->user());
        Audit::log('teams.disconnected', $request->user());

        return response()->json(['ok' => true]);
    }

    private function finish(Request $request, string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return redirect()->to((string) $request->session()->pull('teams_return', route('dashboard')));
    }
}
