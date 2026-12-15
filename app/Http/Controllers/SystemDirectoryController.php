<?php

namespace App\Http\Controllers;

use App\Models\SystemCategory;
use App\Models\UniversitySystem;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SystemDirectoryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'favorites' => ['nullable', 'boolean'],
        ]);
        $favoriteIds = $user->favoriteSystems()->pluck('systems.id')->all();

        $systems = UniversitySystem::accessibleBy($user)
            ->with('category')
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('system_category_id', $id))
            ->when($filters['favorites'] ?? false, fn ($q) => $q->whereKey($favoriteIds))
            ->orderBy('name')
            ->get();

        return Inertia::render('systems/Index', [
            'systems' => $systems->map(fn (UniversitySystem $s) => $s->toCard($favoriteIds)),
            'categories' => SystemCategory::orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    /**
     * In-app viewer (tabs): the system loads in a frame through the audited launch route, so the PWA
     * never leaves CPSU ONE's URL. Only "CPSU ONE sign-in" systems; Google login refuses frames.
     */
    public function view(UniversitySystem $system): Response|RedirectResponse
    {
        Gate::authorize('launch', $system);

        if ($system->integration_method !== 'cpsu_one') {
            return redirect()->route('systems.launch', $system);
        }

        return Inertia::render('systems/View', ['system' => $system->toCard()]);
    }

    /**
     * Live thumbnail for the directory card: the system's plain page, never a signed sign-in link, so a
     * preview cannot use up a one-time link or sign anyone in, and it is not recorded as a launch.
     * Only "CPSU ONE sign-in" systems, the ones that allow CPSU ONE to frame them.
     */
    public function preview(UniversitySystem $system): RedirectResponse
    {
        Gate::authorize('launch', $system);
        abort_if($system->integration_method !== 'cpsu_one', 404);

        return redirect()->away($system->url);
    }

    /** Authorizes, records the visit, then hands off to the system, which performs its own login. */
    public function launch(Request $request, UniversitySystem $system): RedirectResponse
    {
        Gate::authorize('launch', $system);

        DB::table('user_recent_systems')->upsert(
            [['user_id' => $request->user()->id, 'system_id' => $system->id, 'last_accessed_at' => now(), 'access_count' => 1]],
            ['user_id', 'system_id'],
            ['last_accessed_at' => now(), 'access_count' => DB::raw('access_count + 1')],
        );

        $url = $system->launchUrl($request->user());
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        $link = match (true) {
            isset($q['cpsu_sig']) => 'public_key',
            isset($q['sso_token']) => 'shared_secret',
            default => 'none',
        };
        // Never the link or signature: only its sha256, so a system's failure report can be matched to this click.
        Audit::log('system.launched', $system, array_filter([
            'code' => $system->code,
            'signed' => $link !== 'none',
            'link' => $link,
            'sig_hash' => is_string($q['cpsu_sig'] ?? null) ? hash('sha256', $q['cpsu_sig']) : null,
        ], fn ($v) => $v !== null));

        if ($system->integration_method === 'cpsu_one' && $link === 'none') {
            Audit::log('system.sign_in_failed', $system, ['code' => $system->code, 'reason' => 'cpsu_one_no_key', 'reported_by' => 'cpsu_one']);
        }

        // A fresh signed link per click: never let a browser or proxy reuse this redirect.
        return redirect()->away($url)->header('Cache-Control', 'no-store');
    }

    public function toggleFavorite(Request $request, UniversitySystem $system): RedirectResponse
    {
        Gate::authorize('view', $system);

        $request->user()->favoriteSystems()->toggle([$system->id => ['created_at' => now()]]);

        return back();
    }
}
