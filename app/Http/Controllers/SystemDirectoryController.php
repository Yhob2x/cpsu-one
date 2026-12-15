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
        // Record whether the launch was signed, never the token itself.
        Audit::log('system.launched', $system, ['code' => $system->code, 'signed' => $url !== $system->url]);

        return redirect()->away($url);
    }

    public function toggleFavorite(Request $request, UniversitySystem $system): RedirectResponse
    {
        Gate::authorize('view', $system);

        $request->user()->favoriteSystems()->toggle([$system->id => ['created_at' => now()]]);

        return back();
    }
}
