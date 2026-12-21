<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Settings\ProfileController;
use App\Services\PushNotifier;
use App\Services\TeamsChat;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Floating Messages button: shown when the Entra app is configured; the panel loads chats itself.
            'teams' => fn () => [
                'enabled' => TeamsChat::enabled(),
                'connected' => $request->user()?->microsoft_token !== null,
            ],
            // Web Push public key (null = notifications not set up); the Updates page offers "Turn on" with it.
            'push' => ['key' => PushNotifier::publicKey()],
            'auth' => [
                // avatar: the HRIS photo (AppHeader and UserInfo already show `avatar` when set).
                'user' => $request->user()
                    ? [...$request->user()->toArray(), 'avatar' => ProfileController::avatarUrl($request->user())]
                    : null,
                // UI hints only; every admin route is also authorized on the server.
                'permissions' => fn () => $request->user()?->isSuperAdmin()
                    ? ['*']
                    : ($request->user()?->permissionSlugs() ?? []),
            ],
        ];
    }
}
